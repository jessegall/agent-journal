<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Options\Option;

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
     * The text of the file; none for a record without text yet, which downloads as an empty file.
     *
     * @return Option<string>
     */
    public function downloadBody(): Option;
}
