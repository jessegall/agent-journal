<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Contracts;

/**
 * A file of the repository made ahead of time from the code's own values, written by php artisan terminal:files.
 */
interface PregeneratedFile
{
    /**
     * The file's path in the repository.
     */
    public function path(): string;

    /**
     * The file's text, the same bytes on every run.
     */
    public function contents(): string;
}
