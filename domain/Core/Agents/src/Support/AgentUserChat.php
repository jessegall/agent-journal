<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * {@inheritDoc}
 */
#[Scoped]
final readonly class AgentUserChat implements Contracts\AgentUserChat
{
    public function __construct(private InboxesApi $inboxes, private UserReader $users) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function of(Actor $agent): Option
    {
        $userIds = array_map(static fn (Actor $user): string => $user->actorId(), $this->users->all());
        $filters = InboxFilters::forActor($agent)->matching(ArchiveFilter::Active)->withAnyOf($userIds)->limit(1);

        return $this->inboxes->findFirst($filters)
            ->map(static fn (InboxContract $chat): string => $chat->id);
    }
}
