<?php

use App\Libraries\InstallmentScheduler;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class InstallmentSchedulerTest extends CIUnitTestCase
{
    public function testDownPaymentThenEqualMonthlyInstallments(): void
    {
        $rows = (new InstallmentScheduler())->schedule(1000000, 30, 3, new DateTimeImmutable('2026-12-24'));

        $this->assertSame([300000, 233334, 233333, 233333], array_column($rows, 'amount'));
        $this->assertSame(['2026-12-24', '2027-01-24', '2027-02-24', '2027-03-24'], array_column($rows, 'due_date'));
    }

    public function testRowsAlwaysAddUpToTheTotal(): void
    {
        $scheduler = new InstallmentScheduler();

        foreach (range(100000, 100200) as $total) {
            foreach ([[30, 3], [20, 5], [0, 7], [33, 6]] as [$percent, $count]) {
                $rows = $scheduler->schedule($total, $percent, $count, new DateTimeImmutable('2026-01-01'));
                $this->assertSame($total, array_sum(array_column($rows, 'amount')));
            }
        }
    }

    public function testMonthEndIsClampedAndDoesNotDrift(): void
    {
        $rows = (new InstallmentScheduler())->schedule(400, 25, 3, new DateTimeImmutable('2027-01-31'));

        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'], array_column($rows, 'due_date'));
    }

    public function testFullPaymentIsOneRow(): void
    {
        $rows = (new InstallmentScheduler())->schedule(12345, 100, 0, new DateTimeImmutable('2026-12-24'));

        $this->assertCount(1, $rows);
        $this->assertSame('Full payment', $rows[0]['label']);
        $this->assertSame(12345, $rows[0]['amount']);
    }
}
