<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\ConfirmSetupFolder;

use App\Deprecated\Setups\SetupCommand;

/**
 * The folder the owner's machine reported for the run's one-time command becomes a project, and the run moves to the
 * step its step names for a connected folder.
 *
 * @extends SetupCommand<null>
 *
 * @deprecated
 */
final readonly class ConfirmSetupFolderCommand extends SetupCommand
{
    public const string CONNECTED = 'connected';

    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
