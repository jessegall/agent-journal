<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Access\Contracts\AuthoritySource;
use Spatie\LaravelData\Dto;

/**
 * A signed-in user admitted to inboxes but not the owner: it may use the inboxes it is in and nothing else of the journal.
 *
 * @deprecated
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

    public function isOwner(): bool
    {
        return false;
    }
}
