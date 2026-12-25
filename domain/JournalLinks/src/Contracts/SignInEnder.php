<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Contracts;

use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Exceptions\SignInRefused;
use SensitiveParameter;

/**
 * A service that ends a sign-in it gave, so its key opens nothing any more.
 */
interface SignInEnder
{
    /**
     * Ends the sign-in at the service.
     *
     * @param  SignIn  $signIn
     *
     * @throws SignInRefused when the service is not reached
     */
    public function end(#[SensitiveParameter] SignIn $signIn): void;
}
