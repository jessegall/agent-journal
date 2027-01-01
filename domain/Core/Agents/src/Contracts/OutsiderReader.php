<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads in which inboxes someone of another journal takes part, who reads every message there.
 */
#[Scoped]
#[Bind(Support\OutsiderReader::class)]
interface OutsiderReader
{
    /**
     * Whether a member of the inbox comes from another journal.
     */
    public function isIn(string $inboxId): bool;

    /**
     * Whether the actor comes from outside.
     */
    public function isOutsider(string $actorId): bool;
}
