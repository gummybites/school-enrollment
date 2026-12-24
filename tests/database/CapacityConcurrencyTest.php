<?php

use App\Services\EnrollmentService;
use Tests\Support\SchoolTestCase;

/**
 * Real concurrency: separate PHP processes, each with its own MySQL connection,
 * all released at the same instant to grab the only seat of CC104-B.
 *
 * @internal
 */
final class CapacityConcurrencyTest extends SchoolTestCase
{
    private const CONTENDERS = 8;
    private const SECTION    = 5; // capacity 1

    public function testOnlyOneOfManySimultaneousRequestsGetsTheLastSlot(): void
    {
        $service     = new EnrollmentService($this->db);
        $enrollments = [];

        for ($i = 0; $i < self::CONTENDERS; $i++) {
            $this->db->table('students')->insert([
                'first_name' => 'Racer', 'last_name' => "Number{$i}", 'birth_date' => '2007-01-01', 'sex' => 'F', 'program_id' => 1,
            ]);
            $student = $this->db->insertID();
            $this->db->table('student_grades')->insert(['student_id' => $student, 'subject_id' => 3, 'term_id' => 1, 'remarks' => 'passed']);
            $enrollments[] = $service->open($student, 2);
        }

        $results = $this->race(array_map(static fn (int $id): array => [$id, self::SECTION], $enrollments));

        $this->assertSame(1, count(array_keys($results, 'OK', true)), implode(' | ', $results));
        $this->assertSame(self::CONTENDERS - 1, count(array_keys($results, 'Section is already full', true)), implode(' | ', $results));
        $this->seeNumRecords(1, 'enrollment_subjects', ['section_id' => self::SECTION]);
        $this->seeInDatabase('sections', ['id' => self::SECTION, 'enrolled_count' => 1]);
    }

    public function testSameStudentCannotGetConflictingSubjectsBySendingTwoRequestsAtOnce(): void
    {
        $id = (new EnrollmentService($this->db))->open(2, 2);

        // CC104-A and ENG101-B both meet Mon/Wed 09:00.
        $results = $this->race([[$id, 4], [$id, 12]]);

        $this->assertSame(1, count(array_keys($results, 'OK', true)), implode(' | ', $results));
        $this->seeNumRecords(1, 'enrollment_subjects', ['enrollment_id' => $id]);
    }

    /**
     * @param list<array{int, int}> $attempts [enrollment id, section id]
     *
     * @return list<string> one outcome per attempt
     */
    private function race(array $attempts): array
    {
        $startAt   = (string) (microtime(true) + 1.5);
        $processes = [];

        foreach ($attempts as [$enrollment, $section]) {
            $process = proc_open(
                [PHP_BINARY, ROOTPATH . 'spark', 'enroll:attempt', (string) $enrollment, (string) $section, $startAt, 'tests'],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                ROOTPATH,
            );
            $processes[] = [$process, $pipes];
        }

        return array_map(static function (array $entry): string {
            [$process, $pipes] = $entry;
            $output            = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
            proc_close($process);

            return preg_match('/RESULT:(.+)/', $output, $m) ? trim($m[1]) : "NO RESULT: {$output}";
        }, $processes);
    }
}
