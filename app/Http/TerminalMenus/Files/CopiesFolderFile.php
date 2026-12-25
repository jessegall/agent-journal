<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Files;

use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * The folder with the copies of projects on a machine, as the terminal's scripts use it.
 */
final readonly class CopiesFolderFile implements PregeneratedFile
{
    public function __construct(
        #[Config('journal.copies_folder')]
        private string $folder,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function path(): string
    {
        return 'resources/terminal/lib/copies-folder.sh';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contents(): string
    {
        return <<<SH
            # The folder with the copies of projects the journal made, from journal.copies_folder. Written by
            # php artisan terminal:files.
            COPIES="\${HOME:-}/{$this->folder}"

            SH;
    }
}
