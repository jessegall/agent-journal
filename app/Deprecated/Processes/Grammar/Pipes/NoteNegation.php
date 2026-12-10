<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedNode;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedPipedCommandList;
use App\Deprecated\Shell\Enums\TokenType;

/**
 * Steps past the ! that negates a shell pipeline, and notes where it stood.
 *
 * @deprecated
 */
final readonly class NoteNegation implements Pipe
{
    public function handle(UnparsedNode $toParse): UnparsedPipedCommandList
    {
        $cursor = $toParse->cursor();

        if (! $cursor->is(TokenType::Bang)) {
            return new UnparsedPipedCommandList($toParse);
        }

        $start = $cursor->position();
        $cursor->advance();

        return new UnparsedPipedCommandList($toParse, $start);
    }
}
