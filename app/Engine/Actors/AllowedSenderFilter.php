<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\ActorOriginReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * Selects, from many senders at once, those who may put an agent to work, by the same rule as WorkerAccess.
 */
#[Scoped]
final readonly class AllowedSenderFilter
{
    public function __construct(
        private ActorUserReader $users,
        private UserActorType $userType,
        private ActorOriginReader $origins,
        private JournalOwners $owners,
    ) {}

    /**
     * The senders allowed to put the worker to work, including senders whose actor no longer exists.
     *
     * @param  list<string>  $senderIds
     * @param  string  $workerId
     * @return list<string>
     */
    public function allowedOf(array $senderIds, string $workerId): array
    {
        if ($senderIds === [] || $this->isOpenToAll($workerId)) {
            return $senderIds;
        }

        $userId = $this->users->userIdOf($workerId);
        $allowed = [...$this->users->idsUnder($userId), ...$this->owners->ids(), $workerId];
        $found = Models\Actor::query()->whereKey($senderIds)->textsOf('id');

        return array_values(array_unique([
            ...array_intersect($senderIds, $allowed),
            ...array_diff($senderIds, $found),
        ]));
    }

    /**
     * Whether the worker is nobody's agent: a user, or someone of another journal.
     */
    private function isOpenToAll(string $workerId): bool
    {
        return $this->userType->includesAnyOf([$workerId]) || $this->origins->originsOf([$workerId]) !== [];
    }
}
