<?php

declare(strict_types=1);

namespace App\Shell\Commands\WriteShellCommandReader;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ReaderDefinition;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * An agent writes the reader of a program its project classified: the rules that turn its output into a result.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(WriteShellCommandReaderHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Create)]
final readonly class WriteShellCommandReaderCommand extends ShellCommand
{
    public function __construct(public ReaderDefinition $reader, public string $program) {}
}
