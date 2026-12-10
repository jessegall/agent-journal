<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\Contracts\Actor;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * The private channel of one user: only that signed-in user joins it, and only while Access lets them use the
 * journal. The id in the channel name is compared with the session's user, never trusted on its own.
 *
 * @deprecated
 */
final readonly class UserChannel
{
    public const string PATTERN = 'journal.user.{userId}';

    public function __construct(private Gate $gate) {}

    public static function nameFor(string $userId): string
    {
        return "journal.user.{$userId}";
    }

    public function join(Actor $user, string $userId): bool
    {
        return (string) $user->actorId() === $userId
            && $this->gate->forUser($user)->any(['useJournal', 'useInboxes'], User::class);
    }
}
