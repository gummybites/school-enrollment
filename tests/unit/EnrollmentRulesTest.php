<?php

use App\Libraries\EnrollmentRules;
use App\Libraries\PrerequisiteGraph;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EnrollmentRulesTest extends CIUnitTestCase
{
    private function section(int $subject = 10, string $days = 'Mon,Wed', string $start = '09:00', string $end = '10:30', int $units = 3): array
    {
        return ['subject_id' => $subject, 'units' => $units, 'code' => "S{$subject}", 'days' => $days, 'start_time' => $start, 'end_time' => $end];
    }

    private function violation(array $section, array $prerequisites = [], array $passed = [], array $load = []): ?string
    {
        return (new EnrollmentRules())->violation($section, $prerequisites, $passed, $load);
    }

    public function testAllowedWhenNothingIsInTheWay(): void
    {
        $this->assertNull($this->violation($this->section()));
    }

    public function testAllPrerequisitesMustBePassed(): void
    {
        $needs = [1 => 'CC101', 2 => 'CC102'];

        $this->assertSame('Missing prerequisite: CC101, CC102', $this->violation($this->section(), $needs));
        $this->assertSame('Missing prerequisite: CC102', $this->violation($this->section(), $needs, [1]));
        $this->assertNull($this->violation($this->section(), $needs, [1, 2]));
    }

    public function testCannotRetakeAPassedSubject(): void
    {
        $this->assertSame('Subject already passed', $this->violation($this->section(), [], [10]));
    }

    public function testCannotTakeTwoSectionsOfOneSubject(): void
    {
        $load = [$this->section(10, 'Sat')];

        $this->assertSame('Subject already in this load', $this->violation($this->section(), [], [], $load));
    }

    public function testScheduleConflictNeedsASharedDayAndOverlappingTime(): void
    {
        $load = [$this->section(11, 'Wed,Fri', '10:00', '11:00')];

        $this->assertSame('Schedule conflicts with S11', $this->violation($this->section(), [], [], $load));
        $this->assertNull($this->violation($this->section(10, 'Tue'), [], [], $load), 'different day');
        $this->assertNull($this->violation($this->section(10, 'Wed', '11:00', '12:00'), [], [], $load), 'back to back');
    }

    public function testUnitLimit(): void
    {
        $load = [$this->section(1, 'Sat', '07:00', '08:00', 22)];

        $this->assertNull($this->violation($this->section(units: 2), [], [], $load));
        $this->assertSame('Would exceed 24 units', $this->violation($this->section(units: 3), [], [], $load));
    }

    public function testCircularPrerequisitesAreDetected(): void
    {
        $graph = [2 => [1], 3 => [2]];
        $check = new PrerequisiteGraph();

        $this->assertTrue($check->createsCycle($graph, 1, [1]), 'itself');
        $this->assertTrue($check->createsCycle($graph, 1, [3]), 'indirect loop');
        $this->assertFalse($check->createsCycle($graph, 3, [1, 2]));
    }
}
