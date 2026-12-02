<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Accounts\Data\SignInCard;
use App\Accounts\Enums\SignInMethod;

/**
 * One way a driver signs an account in, as its sign-in card shows it.
 */
interface SignInProtocol
{
    /**
     * The way of signing in this protocol carries out.
     */
    public function method(): SignInMethod;

    /**
     * What the method's card says about this sign-in, in the driver's own words.
     */
    public function card(): SignInCard;
}
