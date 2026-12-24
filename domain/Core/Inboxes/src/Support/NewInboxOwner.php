<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Options\Option;

/**
 * Says who a new inbox belongs to: its first member, or the user that one works for once that user takes part too. The
 * user of somebody else never gets one this way, as the agents in a chat may use the integrations of its owner.
 */
final readonly class NewInboxOwner
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * The owner among the members; none for an inbox without any.
     *
     * @param  list<string>  $memberIds
     * @return Option<string>
     */
    public function among(array $memberIds): Option
    {
        $first = Option::fromValue($memberIds[0] ?? null);

        return $first->map($this->users->userIdOf(...))
            ->filter(static fn (string $userId): bool => in_array($userId, $memberIds, strict: true))
            ->orElse($first);
    }
}
