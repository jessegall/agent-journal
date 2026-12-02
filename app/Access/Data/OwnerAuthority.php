<?php

declare(strict_types=1);

namespace App\Access\Data;

use App\Access\Contracts\AuthoritySource;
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
}
