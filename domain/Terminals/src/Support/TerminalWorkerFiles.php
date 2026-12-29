<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Machines\Contracts\MachineWorkerFiles;
use Domain\Terminals\Files\MachineWorkerFile;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * The worker of a terminal and the command that opens it again, as a connected machine gets them.
 */
final readonly class TerminalWorkerFiles implements MachineWorkerFiles
{
    private const string COMMAND = 'domain/Terminals/resources/terminal/connect-command.sh';

    public function __construct(private Filesystem $files, private MachineWorkerFile $script) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function worker(): string
    {
        return $this->script->contents();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(): string
    {
        return $this->files->get(base_path(self::COMMAND));
    }
}
