<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Options\Option;

/**
 * A driver that runs in a terminal on the user's machine.
 */
interface TerminalDriver extends Driver
{
    /**
     * The ways a waiting message can reach the driver, the default first.
     *
     * @return non-empty-list<DeliveryMethod>
     */
    public static function deliveryMethods(): array;

    /**
     * Whether the driver on the user's machine can sign in with an account the journal holds; when it cannot, it works
     * on the machine's own login, and a start offers no other account.
     */
    public static function signsInWithHeldAccounts(): bool;

    /**
     * Whether a new start can carry on one of the driver's own past sessions of the folder, which it keeps on the user's
     * machine.
     */
    public static function resumesSessions(): bool;

    /**
     * The line a user types in the driver to go on with the model.
     */
    public static function modelLine(string $model): string;

    /**
     * The line a user types in the driver to go on with the effort.
     */
    public static function effortLine(string $effort): string;

    /**
     * The line a user types in the driver to compact its context after that many tokens, or when it finds best for 0;
     * none when a running driver has no such line, so the window counts from its next start.
     *
     * @param  int  $window
     * @return Option<string>
     */
    public static function compactWindowLine(int $window): Option;
}
