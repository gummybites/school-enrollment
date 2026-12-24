<?php

namespace App\Services;

use App\Libraries\EnrollmentRules;
use App\Libraries\FeeCalculator;
use App\Libraries\InstallmentScheduler;
use App\Libraries\Money;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\I18n\Time;
use DateTimeImmutable;
use Throwable;

/**
 * Every change to an enrollment goes through here.
 *
 * Concurrency design:
 *  - Each operation runs in a transaction that first locks the enrollment row
 *    (SELECT ... FOR UPDATE), so two requests for the same student queue up.
 *  - A slot is taken with a single conditional UPDATE
 *    (... SET enrolled_count = enrolled_count + 1 WHERE enrolled_count < capacity),
 *    so two students cannot both take the last one.
 *  - A CHECK constraint on sections is the backstop.
 *  - Lock order is always enrollment, then sections by id.
 */
class EnrollmentService
{
    private const DEADLOCK = 1213;
    private const DUPLICATE_KEY = 1062;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /** Returns the student's enrollment id for the term, creating or reviving it. */
    public function open(int $studentId, int $termId): int
    {
        $student = $this->db->table('students')->where('id', $studentId)->get()->getRowArray();
        if ($student === null || $student['status'] !== 'active') {
            throw new EnrollmentException('Only active students can enroll');
        }

        // One statement, so a double click cannot create two. LAST_INSERT_ID(id)
        // makes insertID() return the existing row's id on a duplicate.
        $this->db->query(
            "INSERT INTO enrollments (student_id, term_id) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), status = IF(status = 'cancelled', 'draft', status)",
            [$studentId, $termId],
        );

        return (int) $this->db->insertID();
    }

    public function addSection(int $enrollmentId, int $sectionId): void
    {
        $this->transaction(function () use ($enrollmentId, $sectionId): void {
            $enrollment = $this->lockDraft($enrollmentId);

            $section = $this->db->table('sections s')
                ->select('s.*, j.units, j.code AS subject_code')
                ->join('subjects j', 'j.id = s.subject_id')
                ->where('s.id', $sectionId)
                ->get()->getRowArray();

            if ($section === null || (int) $section['term_id'] !== (int) $enrollment['term_id']) {
                throw new EnrollmentException('That section is not offered this term');
            }

            $reason = (new EnrollmentRules())->violation(
                ['subject_id' => (int) $section['subject_id'], 'units' => (int) $section['units']] + $section,
                $this->prerequisites((int) $section['subject_id']),
                $this->passedSubjects((int) $enrollment['student_id']),
                $this->load($enrollmentId),
            );
            if ($reason !== null) {
                throw new EnrollmentException($reason);
            }

            // Check and increment in one statement. A concurrent transaction
            // waits on the row lock, then re-evaluates the WHERE on fresh data.
            $this->db->query(
                'UPDATE sections SET enrolled_count = enrolled_count + 1 WHERE id = ? AND enrolled_count < capacity',
                [$sectionId],
            );
            if ($this->db->affectedRows() !== 1) {
                throw new EnrollmentException('Section is already full');
            }

            $this->db->table('enrollment_subjects')->insert([
                'enrollment_id' => $enrollmentId,
                'section_id'    => $sectionId,
                'subject_id'    => $section['subject_id'],
            ]);
        });
    }

    public function removeSection(int $enrollmentId, int $sectionId): void
    {
        $this->transaction(function () use ($enrollmentId, $sectionId): void {
            $this->lockDraft($enrollmentId);
            $this->release($enrollmentId, $sectionId);
        });
    }

    /** Works out the fees without saving anything. */
    public function preview(int $enrollmentId, int $planId, ?DateTimeImmutable $on = null): array
    {
        $on ??= new DateTimeImmutable(Time::now()->toDateTimeString());

        $enrollment = $this->db->table('enrollments e')
            ->select('e.term_id, s.scholarship_percent')
            ->join('students s', 's.id = e.student_id')
            ->where('e.id', $enrollmentId)
            ->get()->getRowArray();
        $plan = $this->db->table('payment_plans')->where('id', $planId)->get()->getRowArray();

        if ($enrollment === null || $plan === null) {
            throw new EnrollmentException('Unknown enrollment or payment plan');
        }

        $subjects = array_map(
            static fn (array $row): array => ['units' => $row['units'], 'lab_units' => $row['lab_units']],
            $this->load($enrollmentId),
        );
        $feeItems = array_map(
            static fn (array $row): array => [
                'name' => $row['name'], 'basis' => $row['basis'], 'amount' => Money::toCents($row['amount']),
            ],
            $this->db->table('fee_items')->where('term_id', $enrollment['term_id'])->orderBy('id')->get()->getResultArray(),
        );

        $fees = (new FeeCalculator())->compute($subjects, $feeItems, [
            'Scholarship'         => (int) $enrollment['scholarship_percent'],
            $plan['name'] . ' discount' => (int) $plan['discount_percent'],
        ]);
        $fees['plan']     = $plan;
        $fees['schedule'] = (new InstallmentScheduler())->schedule(
            $fees['total'],
            (int) $plan['down_percent'],
            (int) $plan['installment_count'],
            $on,
        );

        return $fees;
    }

    /** Locks in the load: saves the assessment and installment schedule. */
    public function finalize(int $enrollmentId, int $planId, ?DateTimeImmutable $on = null): void
    {
        $on ??= new DateTimeImmutable(Time::now()->toDateTimeString());

        $this->transaction(function () use ($enrollmentId, $planId, $on): void {
            $enrollment = $this->lockDraft($enrollmentId);
            $load       = $this->load($enrollmentId);

            if ($load === []) {
                throw new EnrollmentException('Add at least one subject first');
            }

            // Grades may have been corrected since the subject was added.
            $passed = $this->passedSubjects((int) $enrollment['student_id']);
            foreach ($load as $row) {
                if (array_diff_key($this->prerequisites($row['subject_id']), array_flip($passed)) !== []) {
                    throw new EnrollmentException("Prerequisite no longer met for {$row['code']}");
                }
            }

            $fees = $this->preview($enrollmentId, $planId, $on);

            $this->db->table('assessments')->insert([
                'enrollment_id' => $enrollmentId,
                'plan_id'       => $planId,
                'total_units'   => $fees['total_units'],
                'gross'         => Money::toDecimal($fees['gross']),
                'discount'      => Money::toDecimal($fees['discount']),
                'total'         => Money::toDecimal($fees['total']),
                'assessed_at'   => $on->format('Y-m-d H:i:s'),
            ]);
            $assessmentId = $this->db->insertID();

            foreach ($fees['lines'] as $i => $line) {
                $this->db->table('assessment_lines')->insert([
                    'assessment_id' => $assessmentId,
                    'line_no'       => $i + 1,
                    'label'         => $line['label'],
                    'amount'        => Money::toDecimal($line['amount']),
                ]);
            }
            foreach ($fees['schedule'] as $row) {
                $this->db->table('installments')->insert(
                    ['assessment_id' => $assessmentId, 'amount' => Money::toDecimal($row['amount'])] + $row,
                );
            }

            $this->setStatus($enrollmentId, 'assessed');
        });
    }

    /** Back to draft so the load can be changed; slots stay reserved. */
    public function reopen(int $enrollmentId): void
    {
        $this->transaction(function () use ($enrollmentId): void {
            if ($this->lock($enrollmentId)['status'] !== 'assessed') {
                throw new EnrollmentException('Only an assessed enrollment can be reopened');
            }
            $this->db->table('assessments')->where('enrollment_id', $enrollmentId)->delete();
            $this->setStatus($enrollmentId, 'draft');
        });
    }

    /** Drops every subject and frees the slots. */
    public function cancel(int $enrollmentId): void
    {
        $this->transaction(function () use ($enrollmentId): void {
            $this->lock($enrollmentId);
            $rows = $this->db->table('enrollment_subjects')->select('section_id')
                ->where('enrollment_id', $enrollmentId)->orderBy('section_id')->get()->getResultArray();

            foreach ($rows as $row) {
                $this->release($enrollmentId, (int) $row['section_id']);
            }
            $this->db->table('assessments')->where('enrollment_id', $enrollmentId)->delete();
            $this->setStatus($enrollmentId, 'cancelled');
        });
    }

    /** @return list<array<string, mixed>> subjects currently in the load */
    public function load(int $enrollmentId): array
    {
        $rows = $this->db->table('enrollment_subjects es')
            ->select('s.id AS section_id, s.code AS section_code, s.subject_id, s.instructor, s.days, s.start_time, s.end_time, s.room, j.code, j.title, j.units, j.lab_units')
            ->join('sections s', 's.id = es.section_id')
            ->join('subjects j', 'j.id = s.subject_id')
            ->where('es.enrollment_id', $enrollmentId)
            ->orderBy('j.code')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            foreach (['section_id', 'subject_id', 'units', 'lab_units'] as $key) {
                $row[$key] = (int) $row[$key];
            }
        }

        return $rows;
    }

    /**
     * Sections of the enrollment's term that are not in the load yet, each with
     * the reason it cannot be added (null if it can).
     */
    public function offerings(int $enrollmentId): array
    {
        $enrollment = $this->db->table('enrollments')->where('id', $enrollmentId)->get()->getRowArray();
        $load       = $this->load($enrollmentId);
        $passed     = $this->passedSubjects((int) $enrollment['student_id']);
        $rules      = new EnrollmentRules();
        $sections   = $this->db->table('sections s')
            ->select('s.*, j.code AS subject_code, j.title, j.units')
            ->join('subjects j', 'j.id = s.subject_id')
            ->where('s.term_id', $enrollment['term_id'])
            ->orderBy('j.code')->orderBy('s.code')
            ->get()->getResultArray();

        $inLoad  = array_column($load, 'section_id');
        $offered = [];

        foreach ($sections as $section) {
            if (in_array((int) $section['id'], $inLoad, true)) {
                continue;
            }
            $section['reason'] = $rules->violation(
                ['subject_id' => (int) $section['subject_id'], 'units' => (int) $section['units']] + $section,
                $this->prerequisites((int) $section['subject_id']),
                $passed,
                $load,
            ) ?? ($section['enrolled_count'] >= $section['capacity'] ? 'Section is already full' : null);
            $offered[] = $section;
        }

        return $offered;
    }

    /** @return array<int, string> */
    private function prerequisites(int $subjectId): array
    {
        $rows = $this->db->table('subject_prerequisites p')
            ->select('j.id, j.code')
            ->join('subjects j', 'j.id = p.prerequisite_id')
            ->where('p.subject_id', $subjectId)
            ->orderBy('j.code')
            ->get()->getResultArray();

        return array_column($rows, 'code', 'id');
    }

    /** @return list<int> */
    private function passedSubjects(int $studentId): array
    {
        $rows = $this->db->table('student_grades')->select('subject_id')
            ->where(['student_id' => $studentId, 'remarks' => 'passed'])
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'subject_id'));
    }

    private function lock(int $enrollmentId): array
    {
        $row = $this->db->query('SELECT * FROM enrollments WHERE id = ? FOR UPDATE', [$enrollmentId])->getRowArray();

        return $row ?? throw new EnrollmentException('Enrollment not found');
    }

    private function lockDraft(int $enrollmentId): array
    {
        $row = $this->lock($enrollmentId);
        if ($row['status'] !== 'draft') {
            throw new EnrollmentException("This enrollment is {$row['status']} and cannot be changed");
        }

        return $row;
    }

    private function release(int $enrollmentId, int $sectionId): void
    {
        $this->db->table('enrollment_subjects')
            ->where(['enrollment_id' => $enrollmentId, 'section_id' => $sectionId])
            ->delete();

        // Only give the slot back if this request actually removed the row.
        if ($this->db->affectedRows() === 1) {
            $this->db->query('UPDATE sections SET enrolled_count = enrolled_count - 1 WHERE id = ?', [$sectionId]);
        }
    }

    private function setStatus(int $enrollmentId, string $status): void
    {
        $this->db->table('enrollments')->where('id', $enrollmentId)->update(['status' => $status]);
    }

    /** Runs $work atomically, retrying if MySQL picks us as a deadlock victim. */
    private function transaction(callable $work): void
    {
        $this->db->transException(true);

        for ($attempt = 1; ; $attempt++) {
            $this->db->transBegin();

            try {
                $work();
                $this->db->transCommit();

                return;
            } catch (Throwable $e) {
                $this->db->transRollback();
                $this->db->resetTransStatus();

                if ($e instanceof DatabaseException && $e->getCode() === self::DEADLOCK && $attempt < 3) {
                    continue;
                }
                if ($e instanceof DatabaseException && $e->getCode() === self::DUPLICATE_KEY) {
                    throw new EnrollmentException('That subject is already in this load', 0, $e);
                }

                throw $e;
            }
        }
    }
}
