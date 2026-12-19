<?php

declare(strict_types=1);

namespace Tests\Fixtures\BlankStrings;

use Domain\Scripts\Data\CreateScriptData;
use Illuminate\Filesystem\Filesystem;

/**
 * Texts with something in them; a blank string '' in a comment is no literal.
 */
final class Kept
{
    /**
     * A space, a zero, a new line, a word and two quotes: none of them is blank.
     *
     * @return list<string>
     */
    public function texts(): array
    {
        return [
            ' ',
            '0',
            "\n",
            'none',
            "''",
        ];
    }

    /**
     * Empties a file and starts an empty script, each with a text that is empty on purpose.
     */
    public function empty(Filesystem $files, string $path): CreateScriptData
    {
        $files->put($path, contents: '');

        return CreateScriptData::new('Untitled', source: '');
    }
}
