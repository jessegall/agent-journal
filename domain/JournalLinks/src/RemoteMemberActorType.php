<?php

declare(strict_types=1);

namespace Domain\JournalLinks;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Override;

/**
 * The type of actor that someone of another journal is, while they take part and after they left.
 */
#[ActorKey('RemoteMember')]
final readonly class RemoteMemberActorType implements ActorType
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return RemoteMember::queryUnder(JournalLink::query())->forActorIds([$actor->actorId()])->exists();
    }
}
