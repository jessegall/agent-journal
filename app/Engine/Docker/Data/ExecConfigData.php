<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dtos\ExecStart;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * The body of an exec create request, in the Engine API's names: the command, its user and folder, with its output
 * and errors attached.
 */
final class ExecConfigData extends JournalData
{
    /**
     * @param  list<string>  $command
     * @param  string  $user
     * @param  string  $workingFolder
     * @param  bool  $isOutputAttached
     * @param  bool  $isErrorAttached
     * @param  list<string>  $environment  each variable as NAME=value
     */
    public function __construct(
        #[MapOutputName('Cmd')]
        public readonly array $command,
        #[MapOutputName('User')]
        public readonly string $user,
        #[MapOutputName('WorkingDir')]
        public readonly string $workingFolder,
        #[MapOutputName('AttachStdout')]
        public readonly bool $isOutputAttached = true,
        #[MapOutputName('AttachStderr')]
        public readonly bool $isErrorAttached = true,
        #[MapOutputName('Env')]
        public readonly array $environment = [],
    ) {}

    /**
     * The configuration Docker is asked to create a run from for the start.
     */
    public static function fromStart(ExecStart $start): self
    {
        $names = array_keys($start->environment);
        $environment = array_map(self::entryOf(...), $names, $start->environment);

        return new self($start->command, $start->user, (string) $start->workingFolder, environment: $environment);
    }

    /**
     * One environment variable as NAME=value.
     */
    private static function entryOf(string $name, string $value): string
    {
        return "{$name}={$value}";
    }
}
