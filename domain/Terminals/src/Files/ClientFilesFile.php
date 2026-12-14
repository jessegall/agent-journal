<?php

declare(strict_types=1);

namespace Domain\Terminals\Files;

use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Domain\Terminals\TerminalBundle;
use Override;

/**
 * The list of the files a machine installs from a release: each with its path in the installed client and in the repository.
 */
final readonly class ClientFilesFile implements PregeneratedFile
{
    public function __construct(private TerminalBundle $bundle) {}

    #[Override]
    public function path(): string
    {
        return 'installer/client-files.txt';
    }

    #[Override]
    public function contents(): string
    {
        return $this->bundle->releaseFiles()[$this->path()];
    }
}
