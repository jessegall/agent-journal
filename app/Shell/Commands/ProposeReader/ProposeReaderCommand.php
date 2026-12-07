<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeReader;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ReaderDefinition;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * An agent, or a user, proposes the reader for a request's declaration revision; it is stored as a draft that never
 * unlocks a run.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(ProposeReaderHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::ChangeShellRequest)]
final readonly class ProposeReaderCommand extends ShellCommand
{
    public function __construct(
        public string $shellRequestId,
        public ReaderDefinition $definition,
        public int $declarationRevision,
    ) {}
}
