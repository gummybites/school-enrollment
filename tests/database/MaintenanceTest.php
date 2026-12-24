<?php

use App\Models\SectionModel;
use App\Models\SubjectModel;
use Tests\Support\SchoolTestCase;

/**
 * Guard rails on the data an administrator maintains.
 *
 * @internal
 */
final class MaintenanceTest extends SchoolTestCase
{
    private function section(array $change = []): array
    {
        return $change + [
            'term_id' => 2, 'subject_id' => 4, 'code' => 'A', 'instructor' => 'L. Aquino', 'days' => 'Mon,Wed',
            'start_time' => '09:00', 'end_time' => '10:30', 'room' => 'LAB-1', 'capacity' => '30',
        ];
    }

    public function testNewSectionIsSaved(): void
    {
        $this->assertSame([], (new SectionModel())->saveSection(null, $this->section(['code' => 'C'])));
        $this->seeInDatabase('sections', ['subject_id' => 4, 'code' => 'C']);
    }

    public function testSectionValidation(): void
    {
        $model = new SectionModel();

        $this->assertNotSame([], $model->saveSection(null, $this->section(['code' => 'C', 'start_time' => '25:00'])));
        $this->assertSame(['End time must be after start time'], $model->saveSection(null, $this->section(['code' => 'C', 'end_time' => '08:00'])));
        $this->assertSame(['That subject already has a section with this code'], $model->saveSection(null, $this->section()));
    }

    public function testCapacityCannotDropBelowEnrolment(): void
    {
        // Kyla holds the one taken seat of CC104-A.
        $this->db->table('sections')->where('id', 4)->update(['enrolled_count' => 2]);

        $errors = (new SectionModel())->saveSection(4, $this->section(['capacity' => '1']));

        $this->assertSame(['Capacity cannot go below the 2 already enrolled'], $errors);
        $this->seeInDatabase('sections', ['id' => 4, 'capacity' => 30]);
        $this->assertSame([], (new SectionModel())->saveSection(4, $this->section(['capacity' => '2'])));
    }

    public function testScheduleIsFrozenOnceStudentsAreIn(): void
    {
        $errors = (new SectionModel())->saveSection(4, $this->section(['start_time' => '15:00', 'end_time' => '16:00']));

        $this->assertSame(['Subject and schedule cannot change while students are enrolled'], $errors);
    }

    public function testSubjectPrerequisitesCannotLoop(): void
    {
        // CC101 cannot require CC104, which already needs CC101 through CC102 and CC103.
        [$id, $errors] = (new SubjectModel())->saveWithPrerequisites(1, ['code' => 'CC101', 'title' => 'Introduction to Computing', 'units' => '3', 'lab_units' => '1'], [4]);

        $this->assertNull($id);
        $this->assertSame(['Those prerequisites would form a loop'], $errors);
    }

    public function testSubjectSaveAndDuplicateCode(): void
    {
        $data  = ['code' => 'IT301', 'title' => 'Systems Integration', 'units' => '3', 'lab_units' => '0'];
        $model = new SubjectModel();

        [$id, $errors] = $model->saveWithPrerequisites(null, $data, [5, 6]);
        $this->assertSame([], $errors);
        $this->seeNumRecords(2, 'subject_prerequisites', ['subject_id' => $id]);

        [$again] = (new SubjectModel())->saveWithPrerequisites(null, $data, []);
        $this->assertNull($again);

        // Saving it again under its own code is fine.
        [$same] = (new SubjectModel())->saveWithPrerequisites($id, $data, [5]);
        $this->assertSame($id, $same);
    }
}
