<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Access\Contracts\AuthoritySource;
use App\Access\Contracts\GrantRegistry;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Enums\AuthorizationType;
use Spatie\LaravelData\Dto;

/**
 * An agent's authority: the admitted profile revision its session was started with.
 */
final class StartProfileAuthority extends Dto implements AuthoritySource
{
    public function __construct(public readonly ProfileSnapshot $profile) {}

    /**
     * Whether the pinned profile admits this application command.
     *
     * @param  class-string<Command<mixed>>  $command
     */
    public function admits(string $command, Authorize $authorize): bool
    {
        return $this->profile->admits($command, $authorize)->isAllowed;
    }

    public function description(): string
    {
        return "revision {$this->profile->revision} of profile {$this->profile->key->key}";
    }

    public function canRunApplicationCommands(): bool
    {
        return true;
    }

    public function canUseEveryProject(): bool
    {
        return false;
    }

    public function canUseAgentProject(): bool
    {
        return true;
    }

    public function profileKey(): string
    {
        return (string) $this->profile->key;
    }

    public function isUnrestricted(): bool
    {
        return $this->profile->authorization->type === AuthorizationType::AllowsEverything;
    }

    public function holds(string $policy, AccessType $access, GrantRegistry $grants): bool
    {
        return $this->profile->authorization->grants($policy, $access);
    }

    public function isOwner(): bool
    {
        return false;
    }
}
