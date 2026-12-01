<?php

declare(strict_types=1);

namespace App\Support\Decisions;

use App\Drivers\Hooks\Enums\AnswerType;
use App\Support\Decisions\Contracts\Answer;

/**
 * An answer that refuses with a reason the agent reads: a refused tool, prompt or stop.
 */
final readonly class Refused implements Answer
{
    public function __construct(private Reason $reason) {}

    public function reason(): Reason
    {
        return $this->reason;
    }

    public function type(): AnswerType
    {
        return AnswerType::Deny;
    }
}
