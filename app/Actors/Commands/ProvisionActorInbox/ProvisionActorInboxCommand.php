<?php

declare(strict_types=1);

namespace App\Actors\Commands\ProvisionActorInbox;

use App\Actors\ActorReference;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;

/**
 * Gives an actor a plain inbox it names as its default.
 *
 * @extends Command<null>
 */
#[ReadsOneSnapshot]
final readonly class ProvisionActorInboxCommand extends Command
{
    public function __construct(
        public ActorReference $actor,
        public string $label,
    ) {}
}
