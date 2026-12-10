<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\WriteShellCommandReader;

use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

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
