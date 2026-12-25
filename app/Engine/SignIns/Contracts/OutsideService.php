<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Contracts;

use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Exceptions\SignInRefused;
use SensitiveParameter;

/**
 * A service outside the journal: what it is called, and how someone signs in to it.
 */
interface OutsideService
{
    /**
     * The short name the journal keeps it under, which never changes.
     */
    public function key(): string;

    /**
     * What it is called.
     */
    public function name(): string;

    /**
     * What someone fills in to sign in, in the order of the form.
     *
     * @return list<SignInFieldData>
     */
    public function signInFields(): array;

    /**
     * Signs in with the answers, and gives what is kept of it.
     *
     * @throws SignInRefused at the field that was wrong, or that is still needed
     */
    public function signIn(#[SensitiveParameter] SignInAnswers $answers): SignIn;
}
