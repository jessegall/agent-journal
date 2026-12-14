<?php

declare(strict_types=1);

namespace Domain\Terminals\Files;

use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Domain\Terminals\TerminalBundle;
use Override;

/**
 * The list of terminal programs the installed client offers.
 */
final readonly class ClientProgramsFile implements PregeneratedFile
{
    public function __construct(private TerminalBundle $bundle) {}

    #[Override]
    public function path(): string
    {
        return 'installer/client-drivers.json';
    }

    #[Override]
    public function contents(): string
    {
        return $this->bundle->releaseFiles()[$this->path()];
    }
}
