<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Access\Contracts\AuthoritySource;
use App\Access\Contracts\GrantRegistry;
use App\Agents\Enums\AccessType;
use Spatie\LaravelData\Dto;

/**
 * The authority of one named trusted entry of the journal itself, such as the engine pass or a host enrolment.
 */
final class TrustedEntryAuthority extends Dto implements AuthoritySource
{
    public function __construct(public readonly string $entry) {}

    public function description(): string
    {
        return "the trusted entry {$this->entry}";
    }

    public function canRunApplicationCommands(): bool
    {
        return false;
    }

    public function canUseEveryProject(): bool
    {
        return true;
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
        return $grants->includes($this->entry, $policy, $access);
    }

    public function isOwner(): bool
    {
        return false;
    }
}
