<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Access\Contracts\AuthoritySource;
use App\Access\Contracts\GrantRegistry;
use App\Agents\Enums\AccessType;
use Spatie\LaravelData\Dto;

/**
 * A signed-in user admitted to inboxes but not the owner: it may use the inboxes it is in and nothing else of the journal.
 */
final class InboxMemberAuthority extends Dto implements AuthoritySource
{
    public function __construct(public readonly string $entry) {}

    public function description(): string
    {
        return "an inbox member admitted through {$this->entry}";
    }

    public function canRunApplicationCommands(): bool
    {
        return false;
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
        return false;
    }

    public function holds(string $policy, AccessType $access, GrantRegistry $grants): bool
    {
        return $grants->includes(GrantRegistry::INBOX_MEMBER, $policy, $access);
    }

    public function isOwner(): bool
    {
        return false;
    }
}
