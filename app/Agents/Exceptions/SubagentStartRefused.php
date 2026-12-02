<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A parent's delegated job was not admitted; a limit names its counter, so the parent may ask its owner for more.
 */
final class SubagentStartRefused extends RuntimeException implements CommandRefusal
{
    public static function delegationOff(): self
    {
        return new self('Delegation through the journal is switched off on this installation.');
    }

    public static function profileNotDelegable(string $profileKey): self
    {
        return new self("Your profile may not delegate to profile {$profileKey}.");
    }

    public static function noOpenAssignment(string $rootId): self
    {
        return new self("Root agent {$rootId} holds no open assignment: ask its owner to authorize one.");
    }

    public static function reuseOff(): self
    {
        return new self('Giving a new job to a child you delegated before is switched off: start a fresh child.');
    }

    public static function notReusable(string $childId): self
    {
        return new self("Agent {$childId} is not an idle child of yours on a reusable profile, so it takes no new job.");
    }

    public static function profileInUse(string $profileKey): self
    {
        return new self("Profile {$profileKey} runs one at a time and another job holds it: wait for that job to end.");
    }

    public static function noOwnBranch(string $projectId): self
    {
        return new self("Project {$projectId} allows no worktrees, so a child that writes would have no branch of its own.");
    }

    public static function nestedNotAdmitted(string $agentId): self
    {
        return new self("Agent {$agentId} works on a delegated job and may not delegate further.");
    }

    public static function limitReached(string $counter, int $used, int $limit): self
    {
        return new self("The {$counter} limit is reached ({$used} of {$limit}): ask your owner for a new assignment.");
    }
}
