<?php

declare(strict_types=1);

namespace App\Http\Dto;

/**
 * The agent a group of records is named after: whose records need no name of their own, and who finds what is shared.
 */
final readonly class OwnerGroupAgent
{
    public function __construct(public string $actorId, public string $name) {}
}
