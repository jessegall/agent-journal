<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\Unparsed\UnparsedWord;
use App\Shell\Enums\NodeType;
use App\Shell\Enums\WordRole;

/**
 * A word before the first argument that starts as NAME= becomes an Assignment node of the command; any other word is
 * an argument.
 */
final readonly class SortWord implements Pipe
{
    public function handle(UnparsedWord $toParse): UnparsedWord
    {
        if ($toParse->role !== WordRole::Unread) {
            return $toParse;
        }

        if ($this->isArgumentWord($toParse)) {
            return $toParse->withRole(WordRole::Argument);
        }

        $draft = $toParse->draft();
        $assignment = $draft->add(NodeType::Assignment, $toParse->word->range, $toParse->command);
        $draft->setWords($assignment, [$toParse->word]);

        return $toParse->withRole(WordRole::Assignment);
    }

    private function isArgumentWord(\App\Processes\Grammar\Unparsed\UnparsedWord $toParse): bool
    {
        return ! $toParse->isBeforeArguments || ! $toParse->word->isAssignment();
    }
}
