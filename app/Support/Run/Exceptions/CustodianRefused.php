<?php

declare(strict_types=1);

namespace App\Support\Run\Exceptions;

use RuntimeException;

/**
 * The host's run custodian could not be reached, or would not take or attach to the run.
 */
final class CustodianRefused extends RuntimeException
{
    public static function unreachable(string $reason): self
    {
        return new self("The run custodian cannot be reached: {$reason}");
    }

    public static function because(string $refusal): self
    {
        return new self("The run custodian refused: {$refusal}");
    }
}
