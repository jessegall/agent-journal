<?php

declare(strict_types=1);

namespace App\Actors\Commands\ProvisionActorInbox;

use App\Actors\ActorCommand;
use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;

/**
 * Gives an actor a plain inbox it names as its default.
 *
 * @extends ActorCommand<null>
 */
#[HandledBy(ProvisionActorInboxHandler::class)]
#[ReadsOneSnapshot]
final readonly class ProvisionActorInboxCommand extends ActorCommand
{
    public function __construct(
        public ActorReference $actor,
        public string $label,
    ) {}
}
