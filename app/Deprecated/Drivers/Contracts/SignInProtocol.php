<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Contracts;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Dtos\SignInCard;

/**
 * One way a driver signs an account in, as its sign-in card shows it.
 *
 * @deprecated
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
