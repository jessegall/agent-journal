<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Extensions\Dto\ExtensionReading;

/**
 * Reads what an extension says about itself from its files as text. Nothing is included, loaded or reflected: an
 * extension does not run here.
 */
final class ExtensionReader
{
    /**
     * What the files say.
     *
     * @param  array<string, string>  $files  the contents of each file by its path
     * @return ExtensionReading
     */
    public function read(array $files): ExtensionReading
    {
        return new ReadingPass($files)->reading();
    }
}
