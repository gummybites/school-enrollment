<?php

namespace App\Commands;

use App\Services\EnrollmentException;
use App\Services\EnrollmentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Tries to add one section from a separate process. The concurrency test starts
 * many of these at once, all waiting for the same instant before they act.
 */
class EnrollAttempt extends BaseCommand
{
    protected $group       = 'Enrollment';
    protected $name        = 'enroll:attempt';
    protected $description = 'Add a section to an enrollment (used by the concurrency test).';
    protected $usage       = 'enroll:attempt <enrollmentId> <sectionId> [startAtUnixTime] [dbGroup]';

    public function run(array $params): int
    {
        $db = db_connect($params[3] ?? null);
        $db->initialize();

        if (isset($params[2])) {
            @time_sleep_until((float) $params[2]);
        }

        try {
            (new EnrollmentService($db))->addSection((int) $params[0], (int) $params[1]);
            CLI::write('RESULT:OK');
        } catch (EnrollmentException $e) {
            CLI::write('RESULT:' . $e->getMessage());
        }

        return 0;
    }
}
