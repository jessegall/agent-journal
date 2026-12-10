<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Docker\Dtos\ExecStart;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * The body of an exec create request, in the Engine API's names: the command, its user and folder, with its output
 * and errors attached.
 *
 * @deprecated
 */
final class ExecConfig extends Data
{
    /**
     * @param  list<string>  $command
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
    ) {}

    public static function fromStart(ExecStart $start): self
    {
        return new self($start->command, $start->user, (string) $start->workingFolder);
    }
}
