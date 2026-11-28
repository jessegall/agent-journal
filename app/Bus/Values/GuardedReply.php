<?php

declare(strict_types=1);

namespace App\Bus\Values;

use App\Engine\Enums\CommandOriginStatus;

/**
 * What a guarded command answered: its origin's status under the command's locks and the value the command returned.
 */
final readonly class GuardedReply
{
    public function __construct(public CommandOriginStatus $status, public mixed $value) {}
}
