<?php

declare(strict_types=1);

namespace App\Http\Pages\Login\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A sign-in whose password matched and that waits for its two-step code, kept in the session between the two steps for a
 * few minutes.
 */
final class PendingSignInData extends JournalData
{
    /**
     * The session key.
     */
    private const string SESSION_KEY = 'login.waiting';

    /**
     * How many minutes the sign-in waits for its code.
     */
    public const int MINUTES_LIMIT = 10;

    public function __construct(
        #[Ulid]
        public readonly string $userId,
        public readonly bool $shouldRemember,
        public readonly CarbonImmutable $startedAt,
    ) {}

    /**
     * The sign-in of the user, waiting for its code from now on.
     */
    public static function start(User $user, bool $shouldRemember): self
    {
        return self::from([
            'userId' => $user->actorId(),
            'shouldRemember' => $shouldRemember,
            'startedAt' => CarbonImmutable::now(),
        ]);
    }

    /**
     * The sign-in the session waits on; none when no password matched in the last minutes.
     *
     * @param  Session  $session
     * @return Option<self>
     */
    public static function fromSession(Session $session): Option
    {
        return Option::fromValue($session->get(self::SESSION_KEY))
            ->map(self::from(...))
            ->filter(static fn (self $pending): bool => $pending->isWaiting());
    }

    /**
     * Forgets the sign-in once it is done.
     */
    public static function forgetIn(Session $session): void
    {
        $session->forget(self::SESSION_KEY);
    }

    /**
     * Keeps the sign-in in the session until its code is given.
     */
    public function keepIn(Session $session): void
    {
        $session->put(self::SESSION_KEY, $this->toArray());
    }

    /**
     * Whether the sign-in still waits for its code.
     */
    private function isWaiting(): bool
    {
        return $this->startedAt->addMinutes(self::MINUTES_LIMIT)->isFuture();
    }
}
