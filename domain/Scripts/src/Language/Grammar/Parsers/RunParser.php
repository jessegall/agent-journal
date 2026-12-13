<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\RunNode;
use Domain\Scripts\Language\Grammar\Nodes\StatementNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;

/**
 * Parses RUN with the key of a command, which is one word.
 */
final readonly class RunParser implements StatementTypeParser
{
    /**
     * The characters a key never holds.
     */
    private const string NO_KEY = " \t\"()=!,";

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function parse(ParseCursor $cursor, SourcePosition $position): StatementNode
    {
        $commandKey = $cursor->restOfLine();

        if ($this->isNoKey($commandKey)) {
            $cursor->refuse(__('scripts.language.grammar.parsers.run.parse.refuse'));
        }

        $cursor->takeRestOfLine();

        return new RunNode($commandKey, $position);
    }

    /**
     * Whether the text is empty or more than one word.
     */
    private function isNoKey(string $text): bool
    {
        return $text === '' || strpbrk($text, self::NO_KEY) !== false;
    }
}
