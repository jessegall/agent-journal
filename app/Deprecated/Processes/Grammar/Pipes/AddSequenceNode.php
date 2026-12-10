<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Lines\ScannedSource;
use App\Deprecated\Processes\Grammar\Unparsed\GrammarContext;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedList;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * Opens the Sequence node of a scanned source and hands on the list to read into it.
 *
 * @deprecated
 */
final readonly class AddSequenceNode implements Pipe
{
    public function handle(ScannedSource $scanned): UnparsedList
    {
        $source = $scanned->source;
        $cursor = new TokenCursor($scanned->tokens, $source->offset);
        $range = new SourceRange($source->offset, $source->offset + strlen($source->text));
        $sequence = $source->draft->add(NodeType::Sequence, $range, $source->parent);

        return new UnparsedList(new GrammarContext($source, $cursor), $sequence, $source->depth);
    }
}
