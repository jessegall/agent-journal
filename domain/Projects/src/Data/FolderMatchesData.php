<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The folders of the user's machine whose names hold the words searched for, the line above them, the line shown
 * when none matches, or why the system bridge could not search.
 */
#[TypeScript]
final class FolderMatchesData extends Data
{
    /**
     * @param  list<string>  $folders
     */
    public function __construct(
        public readonly string $words,
        public readonly array $folders,
        public readonly string $label,
        public readonly string $noMatchText,
        public readonly string|null $failure = null,
    ) {}
}
