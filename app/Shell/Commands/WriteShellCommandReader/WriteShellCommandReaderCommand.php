<?php

declare(strict_types=1);

namespace App\Shell\Commands\WriteShellCommandReader;

use App\Shell\Data\ReaderDefinition;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * An agent writes the reader of a program its project classified: the rules that turn its output into a result.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class WriteShellCommandReaderCommand extends ShellCommand
{
    public function __construct(public ReaderDefinition $reader, public string $program) {}
}
