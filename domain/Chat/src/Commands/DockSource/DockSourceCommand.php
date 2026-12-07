<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockSource;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Inboxes\Policies\InboxPolicy;
use App\Support\Eloquent\Contracts\Identifiable;
use Domain\Chat\ChatCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * Docks one readable source in a conversation the actor takes part in, for both sides of it: the one named, or the only
 * one it has. Source visibility and project ownership are read separately without locking the source.
 *
 * @extends ChatCommand<DockResult>
 */
#[HandledBy(DockSourceHandler::class)]
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(InboxPolicy::class, AccessType::ChangeDock)]
final readonly class DockSourceCommand extends ChatCommand
{
    public DockIdentity $source;

    public function __construct(
        public string $inboxId,
        Identifiable $source,
        public string $presentation = DockDefinition::DEFAULT_PRESENTATION,
    ) {
        $this->source = DockIdentity::of($source);
    }

}
