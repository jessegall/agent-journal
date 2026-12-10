<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Exceptions\SignInReceiptUnnamed;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Prohibits;
use Spatie\LaravelData\Attributes\Validation\RequiredWithout;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner asks what became of one sign-in start under its request key: a new account's start names its driver,
 * a renewal names its account.
 *
 * @deprecated
 */
#[TypeScript]
final class SignInReceiptInput extends Data
{
    public function __construct(
        #[Max(128)]
        public readonly string $key,
        #[RequiredWithout('account'), Prohibits('account'), Max(64)]
        public readonly string|Optional $driver,
        #[RequiredWithout('driver'), Max(64)]
        public readonly string|Optional $account,
    ) {}

    public function isRenewal(): bool
    {
        return is_string($this->account);
    }

    /**
     * @return class-string
     */
    public function command(): string
    {
        if ($this->isRenewal()) {
            return SignInAgainCommand::class;
        }

        return StartSignInCommand::class;
    }

    public function target(): string
    {
        return match (true) {
            is_string($this->account) => SignInAgainCommand::receiptKeyFor($this->account),
            is_string($this->driver) => StartSignInCommand::receiptKeyFor($this->driver),
            default => throw SignInReceiptUnnamed::for($this->key),
        };
    }
}
