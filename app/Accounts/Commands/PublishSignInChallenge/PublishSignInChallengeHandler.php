<?php

declare(strict_types=1);

namespace App\Accounts\Commands\PublishSignInChallenge;

use App\Accounts\Exceptions\SignInChallengeRefused;
use App\Accounts\SignInChallenges;
use App\Accounts\SignInProtocols;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Accounts\AccountsChanged;
use App\Models\Accounts\SignInAttempt;
use App\Values\SignInChallenge;
use Generator;

/**
 * Keeps the challenge for the user until the attempt's deadline, and notifies the page a challenge waits, without it.
 */
final readonly class PublishSignInChallengeHandler implements CommandHandler
{
    public function __construct(
        private SignInChallenges $challenges,
        private SignInProtocols $protocols,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(PublishSignInChallengeCommand $command): Generator
    {
        $attempt = SignInAttempt::findRunBy($command->hostId, $command->attemptId);

        if (! $attempt->isLive()) {
            return;
        }

        $hosts = $this->protocols->for($attempt->account_protocol, $attempt->method)->signInHosts();

        if (! $hosts->admits($command->address)) {
            throw SignInChallengeRefused::untrustedAddress($attempt->id);
        }

        $challenge = new SignInChallenge($command->address, $command->code);
        $this->challenges->publish($attempt->id, $challenge, $attempt->expires_at);

        yield new AfterCommit(
            new AccountsChanged($attempt->account_protocol, $attempt->account_id ?? $attempt->id),
        );
    }
}
