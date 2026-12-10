<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ProposeReader;

use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * An agent, or a user, proposes the reader for a request's declaration revision; it is stored as a draft that never
 * unlocks a run.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class ProposeReaderCommand extends ShellCommand
{
    public function __construct(
        public string $shellRequestId,
        public ReaderDefinition $definition,
        public int $declarationRevision,
    ) {}
}
