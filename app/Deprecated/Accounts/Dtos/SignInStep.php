<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Dtos;

use App\Deprecated\Accounts\Commands\EndSignIn\EndSignInCommand;
use App\Deprecated\Accounts\Commands\PublishSignIn\PublishSignInCommand;
use App\Deprecated\Accounts\Enums\SignInStatus;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What a look at a sign-in leaves to do: watch it again, nothing more, end it with a reason, or sign its account in.
 *
 * @deprecated
 */
final readonly class SignInStep
{
    private function __construct(
        public bool $isWatching,
        private SignInStatus|null $endStatus = null,
        private string $endReason = '',
        private bool $publishes = false,
    ) {}

    /**
     * The sign-in still runs and is looked at again.
     */
    public static function watching(): self
    {
        return new self(true);
    }

    /**
     * Nothing more to do now.
     */
    public static function done(): self
    {
        return new self(false);
    }

    /**
     * The sign-in ends without signing in, for the reason given.
     */
    public static function ended(SignInStatus $status, string $reason): self
    {
        return new self(false, $status, $reason);
    }

    /**
     * The login the sign-in staged signs its account in.
     */
    public static function published(): self
    {
        return new self(false, publishes: true);
    }

    /**
     * The command that takes the step for the attempt, none when the step changes nothing.
     *
     * @return Option<EndSignInCommand|PublishSignInCommand>
     */
    public function commandFor(string $attemptId): Option
    {
        if ($this->publishes) {
            return new Some(new PublishSignInCommand($attemptId));
        }

        if ($this->endStatus !== null) {
            return new Some(new EndSignInCommand($attemptId, $this->endStatus, $this->endReason));
        }

        return None::create();
    }
}
