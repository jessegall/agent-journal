<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Commands\ProvisionActorInbox;

use App\Deprecated\Actors\ActorCommand;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;

/**
 * Gives an actor a plain inbox it names as its default.
 *
 * @extends ActorCommand<null>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class ProvisionActorInboxCommand extends ActorCommand
{
    public function __construct(
        public ActorReference $actor,
        public string $label,
    ) {}
}
