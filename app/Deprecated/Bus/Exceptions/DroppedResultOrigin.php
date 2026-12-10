<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use App\Deprecated\States\Engine\Enums\CommandOriginStatus;
use RuntimeException;

/**
 * The origin a child was declared under is no longer eligible: the producer is discarded, and its delivery owner
 * decides what follows.
 *
 * @deprecated
 */
final class DroppedResultOrigin extends RuntimeException
{
    private function __construct(public readonly CommandOriginStatus $status)
    {
        parent::__construct("The answer's origin is no longer eligible: {$status->name}.");
    }

    public static function forStatus(CommandOriginStatus $status): self
    {
        return new self($status);
    }
}
