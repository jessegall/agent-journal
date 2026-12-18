<?php

declare(strict_types=1);

namespace App\Http\Pages\Login\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Illuminate\Contracts\Session\Session;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A sign-in whose password matched and that waits for its two-step code, kept in the session between the two steps.
 */
final class PendingSignInData extends JournalData
{
    /**
     * The session key.
     */
    private const string SESSION_KEY = 'login.pending';

    public function __construct(
        #[Ulid]
        public readonly string $userId,
        public readonly bool $shouldRemember,
    ) {}

    /**
     * The sign-in the session waits on; none when no password matched before.
     *
     * @param  Session  $session
     * @return Option<self>
     */
    public static function fromSession(Session $session): Option
    {
        return Option::fromValue($session->get(self::SESSION_KEY))->map(self::from(...));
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
}
