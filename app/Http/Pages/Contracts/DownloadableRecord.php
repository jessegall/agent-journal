<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A record that can be saved as a file: its name and its text.
 */
interface DownloadableRecord
{
    /**
     * The name the file is saved under, such as tone.md.
     */
    public function downloadName(): string;

    /**
     * The text of the file.
     */
    public function downloadBody(): string;
}
