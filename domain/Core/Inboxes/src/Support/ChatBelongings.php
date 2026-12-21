<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\UserBelongingsSource;
use App\Models\User;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * How many chats a user has that no other user is in.
 */
final readonly class ChatBelongings implements UserBelongingsSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function belongingsOf(array $userIds): array
    {
        $users = static fn (Builder $members): Builder => $members->whereIn('actor_id', User::query()->select('id'));

        return Inbox::query()
            ->whereHas('members', $users, '=', 1)
            ->whereHas('members', static fn (Builder $members): Builder => $members->whereIn('actor_id', $userIds))
            ->withMin(['members as user_id' => $users], 'actor_id')
            ->toBase()
            ->pluck('user_id')
            ->countBy()
            ->map(static fn (int $count): string => trans_choice('inboxes.belongings', $count))
            ->all();
    }
}
