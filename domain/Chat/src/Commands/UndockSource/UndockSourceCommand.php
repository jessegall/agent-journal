<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockSource;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use Domain\Chat\ChatCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * Undocks one entry from a conversation the actor takes part in, the one named or the only one it has, when the
 * entry still docks the source named.
 *
 * @extends ChatCommand<DockResult>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class UndockSourceCommand extends ChatCommand
{
    public DockIdentity $source;

    public function __construct(
        public string $inboxId,
        public string $entryId,
        Identifiable $source,
    ) {
        $this->source = DockIdentity::of($source);
    }

}
