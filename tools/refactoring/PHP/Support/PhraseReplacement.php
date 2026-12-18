<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One pair of a rename map: the words a name holds, the words that replace them, and the path the rename is limited to.
 */
final readonly class PhraseReplacement
{
    /**
     * @param  string  $phrase  the replaced words in lowercase, parted by single spaces
     * @param  string  $replacement  the words that replace them, in the same form
     * @param  Option<string>  $path  the file or folder whose names it renames; none for the whole project
     */
    public function __construct(
        public string $phrase,
        public string $replacement,
        private Option $path = new None(),
    ) {}

    /**
     * Whether the pair renames the names the file declares.
     */
    public function appliesTo(string $file): bool
    {
        return $this->path->map(str_starts_with($file, ?))->getOrElse(true);
    }
}
