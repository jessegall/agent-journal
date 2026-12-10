<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What setup has been told of the first account so far, kept in the session until Create account makes it, so a
 * closed tab starts again with the name and email kept. The password is never kept.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountDraftData extends Data
{
    /**
     * The session key the draft is kept under.
     */
    public const string SESSION_KEY = 'accountDraft';

    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
    ) {}

    public static function blank(): self
    {
        return new self(firstName: '', lastName: '', email: '');
    }

    public function withName(string $firstName, string $lastName): self
    {
        return clone ($this, ['firstName' => $firstName, 'lastName' => $lastName]);
    }

    public function withEmail(string $email): self
    {
        return clone ($this, ['email' => $email]);
    }

    /**
     * The account's name: the first and last name as one, the way the journal keeps it.
     */
    public function name(): string
    {
        return trim("{$this->firstName} {$this->lastName}");
    }

    /**
     * Whether setup knows enough to make the account once a password is chosen.
     */
    public function isComplete(): bool
    {
        return $this->firstName !== '' && $this->email !== '';
    }
}
