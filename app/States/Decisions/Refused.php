<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\Drivers\Hooks\Enums\ReplyType;
use App\States\Contracts\Reply;

/**
 * An answer that refuses with a reason the agent reads: a refused tool, prompt or stop.
 *
 * @deprecated
 */
final readonly class Refused implements Reply
{
    public function __construct(private DecisionReason $reason) {}

    public function reason(): DecisionReason
    {
        return $this->reason;
    }

    public function type(): ReplyType
    {
        return ReplyType::Deny;
    }
}
