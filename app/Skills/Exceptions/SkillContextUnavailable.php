<?php

declare(strict_types=1);

namespace App\Skills\Exceptions;

use App\Engine\Enums\RefusalCode;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use RuntimeException;

/**
 * The facts a skill selection needs cannot be read for this agent: it never started, or it is a subagent started
 * without the profile it needs. Nothing is selected for it.
 */
final class SkillContextUnavailable extends RuntimeException implements CodedRefusal
{
    public static function neverStarted(string $agentId): self
    {
        return new self("Agent {$agentId} has no session to select skills for.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }
}
