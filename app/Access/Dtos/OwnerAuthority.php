<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Access\Contracts\AuthoritySource;
use App\Access\Contracts\GrantRegistry;
use App\Agents\Enums\AccessType;
use Spatie\LaravelData\Dto;

/**
 * The authority of a user the journal's access policy admitted as an owner of this journal.
 */
final class OwnerAuthority extends Dto implements AuthoritySource
{
    public function __construct(public readonly string $entry) {}

    public function description(): string
    {
        return "an owner admitted through {$this->entry}";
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
        return false;
    }

    public function isUnrestricted(): bool
    {
        return true;
    }

    public function holds(string $policy, AccessType $access, GrantRegistry $grants): bool
    {
        return true;
    }

    public function isOwner(): bool
    {
        return true;
    }
}
