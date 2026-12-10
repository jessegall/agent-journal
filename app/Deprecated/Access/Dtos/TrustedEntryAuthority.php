<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Access\Contracts\AuthoritySource;
use Spatie\LaravelData\Dto;

/**
 * The authority of one named trusted entry of the journal itself, such as the engine pass or a host enrolment.
 *
 * @deprecated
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

    public function isOwner(): bool
    {
        return false;
    }
}
