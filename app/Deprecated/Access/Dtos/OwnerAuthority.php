<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Access\Contracts\AuthoritySource;
use Spatie\LaravelData\Dto;

/**
 * The authority of a user the journal's access policy admitted as an owner of this journal.
 *
 * @deprecated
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

    public function isOwner(): bool
    {
        return true;
    }
}
