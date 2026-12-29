<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Contracts;

/**
 * A part of the journal that knows of drivers a user can run beside those they have an account for, such as a program on
 * the user's own machine.
 */
interface ProviderSource
{
    /**
     * The keys of the providers whose program the user can run there.
     *
     * @param  string  $userId
     * @return list<string>
     */
    public function providerKeysOf(string $userId): array;
}
