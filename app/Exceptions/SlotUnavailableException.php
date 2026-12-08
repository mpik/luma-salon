<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when a requested time slot is no longer free (e.g. someone booked it a second earlier). */
class SlotUnavailableException extends RuntimeException
{
}
