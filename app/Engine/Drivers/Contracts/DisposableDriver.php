<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\DisposableAgents\PromptOutcome;

/**
 * How a provider's driver replies to one prompt with nothing else in its context. It is no driver of an agent: it has
 * no run, inbox or session, and starts nobody.
 */
interface DisposableDriver
{
    /**
     * The account provider whose accounts it runs on.
     *
     * @return class-string<AccountProvider>
     */
    public static function provider(): string;

    /**
     * The folder in the container with the journal's own settings of the driver, which one of the reply covers.
     */
    public function settingsFolder(): string;

    /**
     * The text of each settings file of the reply, by its name in that folder; none for a driver that takes them all in
     * its command line.
     *
     * @param  DriverEffort  $effort
     * @return array<string, string>
     */
    public function settingsFiles(DriverEffort $effort): array;

    /**
     * The command line that reads the prompt from its input and prints a reply in the schema.
     *
     * @param  DriverModel  $model
     * @param  DriverEffort  $effort
     * @param  string  $instruction
     * @param  string  $schema
     * @return list<string>
     */
    public function command(DriverModel $model, DriverEffort $effort, string $instruction, string $schema): array;

    /**
     * The answer in what the driver printed and the tokens it measured; an answer only when the driver says it came to
     * a good end and nothing after it is missing.
     */
    public function outcomeOf(string $printed): PromptOutcome;
}
