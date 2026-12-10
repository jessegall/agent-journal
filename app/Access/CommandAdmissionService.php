<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Dtos\AccessDecision;
use App\Access\Enums\AccessRuleType;
use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;

/**
 * Whether the acting actor may run a command: every command, until authorization is added at the MCP edge.
 */
final readonly class CommandAdmissionService implements CommandAdmission
{
    /**
     * Every command is admitted until authorization is added at the MCP edge.
     *
     * @param  class-string<Command<mixed>>  $command
     */
    public function admits(string $command): AccessDecision
    {
        return AccessDecision::allowed(AccessRuleType::ScopeGrant, AgentText::of('core.access.no_profile_limits_actor'));
    }
}
