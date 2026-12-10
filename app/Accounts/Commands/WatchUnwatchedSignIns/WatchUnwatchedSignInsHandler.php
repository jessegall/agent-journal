<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchUnwatchedSignIns;

use App\Accounts\Jobs\WatchSignIn;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Queues a watch for each live sign-in no one has seen for a minute.
 *
 * @deprecated
 */
final readonly class WatchUnwatchedSignInsHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<Collection<int, SignInAttempt>>  $attempts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private SignInAttemptResolver $attempts,

    ) {}

    /**
     * @return Generator<int, WatchSignIn, mixed, void>
     */
    public function handle(WatchUnwatchedSignInsCommand $command): Generator
    {
        foreach ($this->attempts->unwatched($command->limit)->resolve() as $attempt) {
            yield new WatchSignIn($attempt->id);
        }
    }
}
