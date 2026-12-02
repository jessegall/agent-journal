<?php

declare(strict_types=1);

namespace App\Sessions\Exceptions;

use App\Sessions\Enums\StartRefusalType;
use App\Support\Contracts\Refusals\StartRefusal;
use InvalidArgumentException;

/**
 * A start with no driver from the caller, its profile or its parent session.
 */
final class DriverRequired extends InvalidArgumentException implements StartRefusal
{
    public static function forStart(): self
    {
        return new self(StartRefusalType::DriverRequired->explanation());
    }

    public function reason(): StartRefusalType
    {
        return StartRefusalType::DriverRequired;
    }
}
