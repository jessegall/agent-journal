<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\ContextUsage;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ProviderPatience;

/**
 * What receives a running driver's output, its hook calls (answered at once) and its end.
 */
interface DriverListener
{
    /**
     * Receives a piece of the driver's output.
     */
    public function output(DriverOutput $output): void;

    /**
     * Receives that the driver starts writing a text of the type.
     */
    public function startText(DriverTextType $type): void;

    /**
     * Receives the next words of the text the driver is writing.
     */
    public function addWords(string $words): void;

    /**
     * Receives that the text the driver was writing is complete.
     */
    public function finishText(): void;

    /**
     * Receives the tokens the driver used for its model since it last reported some.
     */
    public function addTokens(int $tokens): void;

    /**
     * Receives how many tokens the context of the driver holds, and at how many its model's window is full.
     */
    public function fillContext(ContextUsage $usage): void;

    /**
     * Receives the model the driver says it works on, by the name the driver has of it.
     */
    public function nameModel(string $model): void;

    /**
     * Receives the name of the subscription the driver's account is on.
     */
    public function nameSubscription(string $subscription): void;

    /**
     * Receives how much of the limits of the account's subscription is used, for the windows the driver reported.
     *
     * @param  list<UsageLimitData>  $limits
     */
    public function addUsageLimits(array $limits): void;

    /**
     * Receives that a tool of the driver failed.
     */
    public function failTool(ToolFailure $failure): void;

    /**
     * How long the turn waits for the provider of the driver.
     */
    public function patience(): ProviderPatience;

    /**
     * Answers a hook call of the driver.
     */
    public function hook(): HookResponse;
}
