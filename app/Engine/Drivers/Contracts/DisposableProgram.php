<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Options\Option;

/**
 * How a provider's program replies to one prompt with nothing else in its context.
 */
interface DisposableProgram
{
    /**
     * The folder in the container with the journal's own settings of the program, which an empty one covers.
     */
    public function settingsFolder(): string;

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
     * The values of the reply in what the program printed; none when it gave none in the schema.
     *
     * @param  string  $printed
     * @return Option<array<array-key, mixed>>
     */
    public function replyIn(string $printed): Option;
}
