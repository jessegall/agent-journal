<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\Unparsed\UnparsedNode;
use App\Processes\Grammar\Unparsed\UnparsedPipedCommandList;
use App\Shell\Enums\TokenType;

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
