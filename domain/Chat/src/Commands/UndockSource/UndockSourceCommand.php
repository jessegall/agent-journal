<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockSource;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Eloquent\Contracts\Identifiable;
use Domain\Chat\ChatCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Policies\DockEntryPolicy;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * Undocks one entry from a conversation the actor takes part in, the one named or the only one it has, when the
 * entry still docks the source named.
 *
 * @extends ChatCommand<DockResult>
 */
#[RetainedActorRequestKey]
#[Authorize(DockEntryPolicy::class, AccessType::Edit)]
final readonly class UndockSourceCommand extends ChatCommand
{
    public DockIdentity $source;

    public function __construct(
        public string|null $chat,
        public string $entryId,
        Identifiable $source,
    ) {
        $this->source = DockIdentity::of($source);
    }

}
