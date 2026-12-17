<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Enums\DeliveryMethod;

/**
 * A driver of a program that runs in a terminal on the user's machine.
 */
interface TerminalProgram extends Driver
{
    /**
     * The ways a waiting message can reach the program, the default first.
     *
     * @return non-empty-list<DeliveryMethod>
     */
    public static function deliveryMethods(): array;

    /**
     * Whether the program on the user's machine can sign in with an account the journal holds; when it cannot, it works
     * on the machine's own login, and a start offers no other account.
     */
    public static function signsInWithHeldAccounts(): bool;
}
