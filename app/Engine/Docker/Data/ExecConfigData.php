<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * The body of an exec create request, in the Engine API's names: the command, its user and folder, with its output
 * and errors attached.
 */
final class ExecConfigData extends JournalData
{
    /**
     * @param  list<string>  $command
     * @param  bool  $isOutputAttached
     * @param  bool  $isErrorAttached
     * @param  list<string>  $environment  each variable as NAME=value
     * @param  Option<string>  $user  none for the container's own user
     * @param  Option<string>  $workingFolder  none for the container's own working folder
     */
    public function __construct(
        #[MapOutputName('Cmd')]
        public readonly array $command,
        #[MapOutputName('AttachStdout')]
        public readonly bool $isOutputAttached = true,
        #[MapOutputName('AttachStderr')]
        public readonly bool $isErrorAttached = true,
        #[MapOutputName('Env')]
        public readonly array $environment = [],
        #[MapOutputName('User')]
        public readonly Option $user = new None(),
        #[MapOutputName('WorkingDir')]
        public readonly Option $workingFolder = new None(),
    ) {}

    /**
     * The configuration Docker creates a run from for the start.
     */
    public static function fromStart(ExecStart $start): self
    {
        $names = array_keys($start->environment);
        $environment = array_map(self::entryOf(...), $names, $start->environment);

        return new self(
            $start->command,
            environment: $environment,
            user: $start->user,
            workingFolder: $start->workingFolder,
        );
    }

    /**
     * One environment variable as NAME=value.
     */
    private static function entryOf(string $name, string $value): string
    {
        return "{$name}={$value}";
    }
}
