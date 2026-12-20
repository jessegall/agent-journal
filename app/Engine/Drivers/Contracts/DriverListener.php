<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\HookResponse;

/**
 * What receives a running program's output, its hook calls (answered at once) and its end.
 */
interface DriverListener
{
    /**
     * Receives a piece of the program's output.
     */
    public function output(DriverOutput $output): void;

    /**
     * Receives that the program starts writing a text of the type.
     */
    public function startText(DriverTextType $type): void;

    /**
     * Receives the next words of the text the program is writing.
     */
    public function addWords(string $words): void;

    /**
     * Receives that the text the program was writing is complete.
     */
    public function finishText(): void;

    /**
     * Receives the tokens the program used for its model since it last reported some.
     */
    public function addTokens(int $tokens): void;

    /**
     * Receives how full the context of the program is, in percent of its model's window.
     */
    public function fillContext(int $percent): void;

    /**
     * Receives the name of the subscription the program's account is on.
     */
    public function nameSubscription(string $subscription): void;

    /**
     * Receives how much of the limits of the account's subscription is used, for the windows the program reported.
     *
     * @param  list<UsageLimitData>  $limits
     */
    public function addUsageLimits(array $limits): void;

    /**
     * Answers a hook call of the program.
     */
    public function hook(): HookResponse;
}
