<?php

namespace App\Libraries;

/**
 * Turns a subject load and a term's fee items into assessment lines.
 *
 * Discounts (scholarship and payment plan) apply to tuition only, meaning the
 * per-unit items. Lab and fixed fees are always charged in full.
 */
final class FeeCalculator
{
    /**
     * @param list<array{units: int, lab_units: int}>                 $subjects
     * @param list<array{name: string, basis: string, amount: int}>   $feeItems amount in centavos
     * @param array<string, int>                                      $discounts label => percent
     *
     * @return array{total_units: int, lines: list<array{label: string, amount: int}>, gross: int, discount: int, total: int}
     */
    public function compute(array $subjects, array $feeItems, array $discounts = []): array
    {
        $units    = array_sum(array_column($subjects, 'units'));
        $labUnits = array_sum(array_column($subjects, 'lab_units'));
        $lines    = [];
        $gross    = 0;
        $tuition  = 0;

        // An empty load is not charged anything, not even the fixed fees.
        foreach ($subjects === [] ? [] : $feeItems as $item) {
            [$quantity, $label] = match ($item['basis']) {
                'per_unit'     => [$units, "{$item['name']} ({$units} units)"],
                'per_lab_unit' => [$labUnits, "{$item['name']} ({$labUnits} lab " . ($labUnits === 1 ? 'unit)' : 'units)')],
                'fixed'        => [1, $item['name']],
            };

            if ($quantity === 0) {
                continue;
            }

            $amount = $item['amount'] * $quantity;
            $gross += $amount;
            if ($item['basis'] === 'per_unit') {
                $tuition += $amount;
            }
            $lines[] = ['label' => $label, 'amount' => $amount];
        }

        $discount    = 0;
        $percentLeft = 100;

        foreach ($discounts as $label => $percent) {
            // Discounts are additive but can never exceed the whole tuition.
            $percent = min(max($percent, 0), $percentLeft);
            $percentLeft -= $percent;
            $amount = min(Money::percentOf($tuition, $percent), $tuition - $discount);

            if ($amount > 0) {
                $discount += $amount;
                $lines[] = ['label' => "{$label} ({$percent}% of tuition)", 'amount' => -$amount];
            }
        }

        return [
            'total_units' => $units,
            'lines'       => $lines,
            'gross'       => $gross,
            'discount'    => $discount,
            'total'       => $gross - $discount,
        ];
    }
}
