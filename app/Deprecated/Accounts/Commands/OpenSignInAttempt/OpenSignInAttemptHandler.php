<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\OpenSignInAttempt;

use App\Deprecated\Accounts\Exceptions\SignInRefused;
use App\Deprecated\Accounts\Jobs\WatchSignIn;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Bus\Contracts\AdvisoryLock;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;
use App\Deprecated\Accounts\Commands\OpenSignInAttempt\OpenSignInAttemptCommand;

/**
 * Opens a sign-in under the lock of its account, or of the new account's driver and method, so only one runs at a
 * time: while one still runs it is the one given back, refused when it runs by another method.
 *
 * @deprecated
 */
final readonly class OpenSignInAttemptHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<Collection<int, SignInAttempt>>  $attempts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private SignInAttemptResolver $attempts,

        // ----------[ Dependencies ]----------

        private AdvisoryLock $lock,

    ) {}

    /**
     * @return Generator<int, WatchSignIn, mixed, SignInAttempt>
     *
     * @throws SignInRefused
     */
    public function handle(OpenSignInAttemptCommand $command): Generator
    {
        $driver = $command->driver;
        $method = $command->method;
        $accountId = $command->accountId;

        $lockName = $accountId === null ? "sign-in-new:{$driver}:{$method->value}" : "sign-in-account:{$accountId}";
        [$attempt, $isNew] = $this->lock->lock($lockName, fn (): array => $this->attemptOf($command));
        $needsWatch = $isNew && ! $method->isSecret();

        if ($needsWatch) {
            yield new WatchSignIn($attempt->id);
        }

        return $attempt;
    }

    /**
     * The sign-in still running, or a new one, and whether it is new; taken under the lock so only one opens.
     *
     * @return array{SignInAttempt, bool}
     *
     * @throws SignInRefused when the running sign-in uses another method
     */
    private function attemptOf(OpenSignInAttemptCommand $command): array
    {
        $method = $command->method;
        $live = $this->liveAttempt($command);

        if ($live->isEmpty()) {
            return [
                SignInAttempt::create($command->driver, $method, $command->accountId),
                true,
            ];
        }

        $running = $live->get();

        $isOtherMethod = $running->method !== $method;

        if ($isOtherMethod) {
            throw SignInRefused::anotherMethod($running->id);
        }

        return [
            $running,
            false,
        ];
    }

    /**
     * The newest live attempt of the same sign-in, or none.
     *
     * @return Option<SignInAttempt>
     */
    private function liveAttempt(OpenSignInAttemptCommand $command): Option
    {
        $method = $command->method;
        $accountId = $command->accountId;

        $attempts = $this->attempts->liveOfDriver($command->driver)->resolve();
        $same = $attempts->first(static fn (SignInAttempt $attempt) => $attempt->isSameSignIn($method, $accountId));

        return Option::fromValue($same);
    }
}
