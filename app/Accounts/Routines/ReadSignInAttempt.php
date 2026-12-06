<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Models\SignInAttempt;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use PhpOption\Option;

final readonly class ReadSignInAttempt
{
    /**
     * @param  SignInAttemptResolver<Option<SignInAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Bind('selection.attemptId'), Lock]
        private SignInAttemptResolver $attempt,

    ) {}

    /**
     * @return Option<SignInAttempt>
     */
    public function read(): Option
    {
        return $this->attempt->resolve();
    }
}
