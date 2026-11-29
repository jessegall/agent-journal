<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use App\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A new conversation's first message that cannot be sent again: none failed, or its one retry was taken.
 */
final class FirstMessageRetryRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<FirstMessageRetryRefused>
     */
    use ThrowsLater;

    public static function nothingFailed(string $agentId): self
    {
        return new self("No first message of agent {$agentId}'s new conversation failed to be sent.");
    }

    public static function alreadyRetried(string $agentId): self
    {
        return new self("The first message of agent {$agentId}'s new conversation was sent again already.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }

    protected function status(): int
    {
        return 409;
    }
}
