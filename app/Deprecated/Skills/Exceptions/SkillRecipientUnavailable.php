<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Exceptions;

use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * The facts a skill selection needs cannot be read for this agent: it never started, or it is a subagent started
 * without the profile it needs. Nothing is selected for it.
 *
 * @deprecated
 */
final class SkillRecipientUnavailable extends RuntimeException implements CodedRefusal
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
