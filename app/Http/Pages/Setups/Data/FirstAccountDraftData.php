<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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

    /**
     * @param  Option<string>  $firstName  none until the name step is sent
     * @param  Option<string>  $lastName  none until the name step is sent
     * @param  Option<string>  $email  none until the email step is sent
     */
    public function __construct(
        public readonly Option $firstName = new None(),
        public readonly Option $lastName = new None(),
        public readonly Option $email = new None(),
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
        $first = new Some($firstName);
        $last = new Some($lastName);

        return clone ($this, [
            'firstName' => $first,
            'lastName' => $last,
        ]);
    }

    /**
     * Whether every step has been sent: the name and the email.
     */
    public function isComplete(): bool
    {
        return $this->firstName->isDefined() && $this->lastName->isDefined() && $this->email->isDefined();
    }

    /**
     * The same draft with the email given.
     */
    public function withEmail(string $email): self
    {
        $given = new Some($email);

        return clone ($this, ['email' => $given]);
    }

    /**
     * Keeps the draft in the session for the next step.
     */
    public function keepIn(Session $session): void
    {
        $session->put(self::SESSION_KEY, $this->toArray());
    }
}
