<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Agents\Enums\AccessType;

/**
 * Where the acting actor's authority comes from, installed with its identity in one step: an agent's start profile,
 * an admitted owner, or a named trusted entry of the journal itself. It is never a catch-all profile that allows all.
 */
interface AuthoritySource
{
    /**
     * The source in words, for a refusal or a log line.
     */
    public function description(): string;

    /**
     * Whether an actor under this authority may run the application's own commands at the top level; a trusted entry
     * of the journal runs only its own entry's commands.
     */
    public function canRunApplicationCommands(): bool;

    /**
     * Whether an actor under this authority may work in every project of the journal.
     */
    public function canUseEveryProject(): bool;

    /**
     * Whether an actor under this authority may work in the projects its agent was given.
     */
    public function canUseAgentProject(): bool;

    /**
     * Whether an actor under this authority holds every access, so no policy is asked.
     */
    public function isUnrestricted(): bool;

    /**
     * Whether an actor under this authority holds the access on the policy.
     *
     * @param  class-string<Policy>  $policy
     */
    public function holds(string $policy, AccessType $access, GrantRegistry $grants): bool;

    /**
     * Whether an actor under this authority acts as the journal's owner.
     */
    public function isOwner(): bool;
}
