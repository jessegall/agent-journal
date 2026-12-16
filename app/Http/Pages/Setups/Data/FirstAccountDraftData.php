<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use Illuminate\Contracts\Session\Session;

/**
 * What the first account's setup has been given so far, kept in the session between its steps.
 */
final class FirstAccountDraftData extends JournalData
{
    /**
     * The session key.
     */
    private const string SESSION_KEY = 'setup.first_account';

    public function __construct(
        public readonly string $firstName = '',
        public readonly string $lastName = '',
        public readonly string $email = '',
    ) {}

    /**
     * The draft the session holds; an empty one before the first step.
     */
    public static function fromSession(Session $session): self
    {
        $stored = $session->get(self::SESSION_KEY, []);

        return self::from($stored);
    }

    /**
     * Forgets the draft once the account exists.
     */
    public static function forgetIn(Session $session): void
    {
        $session->forget(self::SESSION_KEY);
    }

    /**
     * The same draft with the name given.
     */
    public function withName(string $firstName, string $lastName): self
    {
        return clone ($this, ['firstName' => $firstName, 'lastName' => $lastName]);
    }

    /**
     * The same draft with the email given.
     */
    public function withEmail(string $email): self
    {
        return clone ($this, ['email' => $email]);
    }

    /**
     * Keeps the draft in the session for the next step.
     */
    public function keepIn(Session $session): void
    {
        $session->put(self::SESSION_KEY, $this->toArray());
    }
}
