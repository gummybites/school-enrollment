<?php

use App\Services\EnrollmentException;
use App\Services\EnrollmentService;
use Tests\Support\SchoolTestCase;

/**
 * Seeded ids used here: students 1 Andrea (passed CC101/102), 2 Marco (also CC103, 50% scholar);
 * sections 3 CC103-A, 4 CC104-A, 5 CC104-B (capacity 1), 9 MATH101-A, 11 ENG101-A.
 *
 * @internal
 */
final class EnrollmentServiceTest extends SchoolTestCase
{
    private function service(): EnrollmentService
    {
        return new EnrollmentService($this->db);
    }

    private function slots(int $sectionId): int
    {
        return (int) $this->db->table('sections')->where('id', $sectionId)->get()->getRow()->enrolled_count;
    }

    private function assertRefused(string $reason, callable $action): void
    {
        try {
            $action();
            $this->fail("Expected refusal: {$reason}");
        } catch (EnrollmentException $e) {
            $this->assertSame($reason, $e->getMessage());
        }
    }

    public function testAddingAndRemovingMovesTheSlotCount(): void
    {
        $service = $this->service();
        $id      = $service->open(1, 2);

        $service->addSection($id, 3);
        $this->assertSame(1, $this->slots(3));

        $service->removeSection($id, 3);
        $service->removeSection($id, 3); // a second click must not free a second slot
        $this->assertSame(0, $this->slots(3));
    }

    public function testOpenIsIdempotent(): void
    {
        $this->assertSame($this->service()->open(1, 2), $this->service()->open(1, 2));
    }

    public function testMissingPrerequisiteIsRefusedAndTakesNoSlot(): void
    {
        $id = $this->service()->open(1, 2);

        $this->assertRefused('Missing prerequisite: CC103', fn () => $this->service()->addSection($id, 4));
        $this->assertSame(1, $this->slots(4)); // Kyla's seat only
    }

    public function testFailedGradeDoesNotSatisfyAPrerequisite(): void
    {
        $id = $this->service()->open(3, 2); // failed CC103

        $this->assertRefused('Missing prerequisite: CC103', fn () => $this->service()->addSection($id, 4));
    }

    public function testFullSectionIsRefused(): void
    {
        $this->db->table('student_grades')->insert(['student_id' => 1, 'subject_id' => 3, 'term_id' => 1, 'remarks' => 'passed']);
        $first  = $this->service()->open(2, 2);
        $second = $this->service()->open(1, 2);
        $this->service()->addSection($first, 5);

        $this->assertRefused('Section is already full', fn () => $this->service()->addSection($second, 5));
        $this->assertSame(1, $this->slots(5));
    }

    public function testDatabaseRefusesOverfillingEvenWithoutTheApplication(): void
    {
        $this->expectException(CodeIgniter\Database\Exceptions\DatabaseException::class);
        $this->db->query('UPDATE sections SET enrolled_count = capacity + 1 WHERE id = 5');
    }

    public function testFinalizeStoresAssessmentAndSchedule(): void
    {
        $service = $this->service();
        $id      = $service->open(2, 2);
        $service->addSection($id, 4);  // CC104, 3 units + 1 lab
        $service->addSection($id, 11); // ENG101, 3 units

        $service->finalize($id, 2, new DateTimeImmutable('2026-12-24'));

        // 6 x 550 + 900 + 500 + 350 + 275.50 = 5325.50, less 50% of 3300 tuition
        $assessment = $this->db->table('assessments')->where('enrollment_id', $id)->get()->getRowArray();
        $this->assertSame('5325.50', $assessment['gross']);
        $this->assertSame('1650.00', $assessment['discount']);
        $this->assertSame('3675.50', $assessment['total']);

        $rows = $this->db->table('installments')->where('assessment_id', $assessment['id'])->orderBy('seq')->get()->getResultArray();
        $this->assertSame(['1102.65', '857.62', '857.62', '857.61'], array_column($rows, 'amount'));

        $this->assertRefused('This enrollment is assessed and cannot be changed', fn () => $service->removeSection($id, 4));
    }

    public function testFinalizeRechecksPrerequisites(): void
    {
        $service = $this->service();
        $id      = $service->open(2, 2);
        $service->addSection($id, 4);
        $this->db->table('student_grades')->where(['student_id' => 2, 'subject_id' => 3])->update(['remarks' => 'incomplete']);

        $this->assertRefused('Prerequisite no longer met for CC104', fn () => $service->finalize($id, 2));
        $this->seeInDatabase('enrollments', ['id' => $id, 'status' => 'draft']);
        $this->dontSeeInDatabase('assessments', ['enrollment_id' => $id]);
    }

    public function testReopenKeepsSlotsAndCancelReleasesThem(): void
    {
        $service = $this->service();
        $id      = $service->open(2, 2);
        $service->addSection($id, 4);
        $service->finalize($id, 1);

        $service->reopen($id);
        $this->assertSame(2, $this->slots(4)); // Kyla already holds one
        $this->dontSeeInDatabase('assessments', ['enrollment_id' => $id]);

        $service->cancel($id);
        $this->assertSame(1, $this->slots(4));
        $this->assertRefused('This enrollment is cancelled and cannot be changed', fn () => $service->addSection($id, 4));
        $this->assertSame($id, $service->open(2, 2));
        $this->seeInDatabase('enrollments', ['id' => $id, 'status' => 'draft']);
    }
}
