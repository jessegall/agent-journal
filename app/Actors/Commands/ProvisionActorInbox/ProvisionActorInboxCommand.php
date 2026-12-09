<?php

declare(strict_types=1);

namespace App\Actors\Commands\ProvisionActorInbox;

use App\Actors\ActorCommand;
use App\Actors\ActorReference;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Enums\CommandEntry;

/**
 * Gives an actor a plain inbox it names as its default.
 *
 * @extends ActorCommand<null>
 */
#[NeedsOneSnapshot]
#[HandledBy(ProvisionActorInboxHandler::class)]
#[CommandEntryAttribute(CommandEntry::Application, 'provision actor inbox')]
final readonly class ProvisionActorInboxCommand extends ActorCommand
{
    public function __construct(
        public ActorReference $actor,
        public string $label,
    ) {}
}
