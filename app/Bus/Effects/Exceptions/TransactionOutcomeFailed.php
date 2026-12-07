<?php

declare(strict_types=1);

namespace App\Bus\Effects\Exceptions;

use App\Bus\Enums\EffectOutcome;
use RuntimeException;
use Throwable;

final class TransactionOutcomeFailed extends RuntimeException
{
    public function __construct(public readonly EffectOutcome $outcome, Throwable $cause)
    {
        parent::__construct($cause->getMessage(), previous: $cause);
    }
}
