<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads a command substitution written in backticks, `commands`, with the tokens of the commands it runs.
 */
final readonly class BacktickReader implements ArgumentValueReader
{
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->peek() === '`';
    }

    #[Override]
    public function read(LexingCursor $cursor): ArgumentValue
    {
        $start = $cursor->position();

        $cursor->advance();

        $insideStart = $cursor->position();

        $cursor->skipToClosing(
            '`',
            true,
            $start,
            __('core.engine.shell.parsing.lexing.argument_value_readers.backtick.read.skip_to_closing'),
        );

        $inside = $cursor->range($insideStart, $cursor->position());
        $tokens = $inside->readRange();

        $cursor->advance();

        return $cursor->valueFrom($start, ArgumentValueType::CommandSubstitution, [], $tokens);
    }
}
