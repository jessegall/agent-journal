<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The folders of the user's machine whose names hold the words searched for, the line above them, the line shown
 * when none matches, or why the system bridge could not search.
 */
#[TypeScript]
final class FolderMatchesData extends JournalData
{
    /**
     * @param  string  $words
     * @param  list<string>  $folders
     * @param  string  $label
     * @param  string  $noMatchText
     * @param  Option<string>  $failure
     */
    public function __construct(
        public readonly string $words,
        public readonly array $folders,
        public readonly string $label,
        public readonly string $noMatchText,
        public readonly Option $failure = new None(),
    ) {}
}
