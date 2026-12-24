<?php

use App\Libraries\Money;

/** A DECIMAL string from the database, or an amount in centavos, as pesos. */
function peso(string|int $amount): string
{
    return Money::format(is_int($amount) ? $amount : Money::toCents($amount));
}

function student_name(array $student): string
{
    return trim("{$student['last_name']}, {$student['first_name']} {$student['middle_name']}");
}

function schedule_text(array $section): string
{
    return str_replace(',', '/', $section['days']) . ' ' . substr($section['start_time'], 0, 5) . '-' . substr($section['end_time'], 0, 5);
}
