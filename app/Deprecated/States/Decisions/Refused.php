<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\Contracts\Reply;
use App\Deprecated\States\Decisions\DecisionReason;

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
