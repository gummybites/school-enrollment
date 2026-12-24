<?php

namespace App\Services;

use RuntimeException;

/** A rule said no. The message is safe to show to the user. */
class EnrollmentException extends RuntimeException
{
}
