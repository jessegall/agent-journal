<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockSource;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Support\Eloquent\Contracts\Identifiable;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Policies\DockPlacementPolicy;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * Undocks one placement from a conversation the actor takes part in, the one named or the only one it has, when the
 * placement still docks the source named.
 *
 * @extends Command<DockResult>
 */
#[RetainedActorRequestKey]
#[Authorize(DockPlacementPolicy::class, AccessType::Edit)]
final readonly class UndockSourceCommand extends Command
{
    public DockIdentity $source;

    public function __construct(
        public string|null $chat,
        public string $placementId,
        Identifiable $source,
    ) {
        $this->source = DockIdentity::of($source);
    }

}
