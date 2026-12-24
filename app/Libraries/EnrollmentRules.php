<?php

namespace App\Libraries;

/**
 * Academic rules for adding one section to a load. Pure: all facts are passed in,
 * and the same method drives both enforcement and the "why not" text on screen.
 * Capacity is deliberately NOT here; it must be checked atomically in the database.
 */
final class EnrollmentRules
{
    public const MAX_UNITS = 24;

    /**
     * @param array{subject_id: int, units: int, days: string, start_time: string, end_time: string} $section
     * @param array<int, string> $prerequisites  subject id => code, required by the section's subject
     * @param list<int>          $passed         subject ids the student has passed
     * @param list<array{subject_id: int, units: int, code: string, days: string, start_time: string, end_time: string}> $load
     *
     * @return string|null reason it is not allowed, or null if it is
     */
    public function violation(array $section, array $prerequisites, array $passed, array $load): ?string
    {
        if (in_array($section['subject_id'], $passed, true)) {
            return 'Subject already passed';
        }

        foreach ($load as $taken) {
            if ($taken['subject_id'] === $section['subject_id']) {
                return 'Subject already in this load';
            }
        }

        $missing = array_diff_key($prerequisites, array_flip($passed));
        if ($missing !== []) {
            return 'Missing prerequisite: ' . implode(', ', $missing);
        }

        foreach ($load as $taken) {
            if ($this->overlaps($section, $taken)) {
                return "Schedule conflicts with {$taken['code']}";
            }
        }

        if (array_sum(array_column($load, 'units')) + $section['units'] > self::MAX_UNITS) {
            return 'Would exceed ' . self::MAX_UNITS . ' units';
        }

        return null;
    }

    /**
     * Two meetings clash when they share a day and their times intersect.
     * Back-to-back classes (one ends as the next starts) do not clash.
     */
    public function overlaps(array $a, array $b): bool
    {
        return array_intersect(explode(',', $a['days']), explode(',', $b['days'])) !== []
            && $a['start_time'] < $b['end_time']
            && $b['start_time'] < $a['end_time'];
    }
}
