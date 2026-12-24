<?php

namespace App\Libraries;

use DateTimeImmutable;

/**
 * Splits a total into a down payment (due now) and equal monthly installments.
 * The rows always add up to the total exactly: leftover centavos go, one each,
 * to the earliest installments.
 */
final class InstallmentScheduler
{
    /**
     * @return list<array{seq: int, label: string, due_date: string, amount: int}>
     */
    public function schedule(int $total, int $downPercent, int $count, DateTimeImmutable $assessedOn): array
    {
        $down = $count === 0 ? $total : Money::percentOf($total, $downPercent);
        $rows = [[
            'seq'      => 1,
            'label'    => $count === 0 ? 'Full payment' : 'Down payment',
            'due_date' => $assessedOn->format('Y-m-d'),
            'amount'   => $down,
        ]];

        if ($count === 0) {
            return $rows;
        }

        $rest  = $total - $down;
        $each  = intdiv($rest, $count);
        $extra = $rest % $count;

        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'seq'      => $i + 1,
                'label'    => "Installment {$i}",
                'due_date' => $this->addMonths($assessedOn, $i)->format('Y-m-d'),
                'amount'   => $each + ($i <= $extra ? 1 : 0),
            ];
        }

        return $rows;
    }

    /** Same day N months later, clamped to month end (31 Jan + 1 = 28/29 Feb). */
    private function addMonths(DateTimeImmutable $date, int $months): DateTimeImmutable
    {
        $first = $date->modify('first day of this month')->modify("+{$months} months");
        $day   = min((int) $date->format('j'), (int) $first->format('t'));

        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day);
    }
}
