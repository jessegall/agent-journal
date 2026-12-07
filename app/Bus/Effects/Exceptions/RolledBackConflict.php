<?php

declare(strict_types=1);

namespace App\Bus\Effects\Exceptions;

use RuntimeException;
use Throwable;

final class RolledBackConflict extends RuntimeException
{
    public function __construct(public readonly Throwable $failure)
    {
        parent::__construct($failure->getMessage(), previous: $failure);
    }
}
