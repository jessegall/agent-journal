<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use Domain\Scripts\Language\KeywordSyntax;

/**
 * A word of the script language: how it is written and the node it becomes.
 */
interface ScriptKeyword
{
    /**
     * What follows the word: a text, a condition, a name, the statements of a block.
     */
    public function syntax(): KeywordSyntax;

    /**
     * What the word does, in one sentence for the writer of a script.
     */
    public function help(): string;
}
