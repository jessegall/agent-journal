<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\SimpleCommandDraft;
use App\Deprecated\Processes\Grammar\SimpleCommandProgress;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Shell\Enums\NodeType;

/**
 * Opens the node of a simple command at the cursor and counts it as an executable segment.
 *
 * @deprecated
 */
final readonly class OpenSimpleCommandNode implements Pipe
{
    public function handle(UnparsedCommand $toParse): SimpleCommandDraft
    {
        $draft = $toParse->draft();
        $start = $toParse->cursor()->position();
        $draft->countExecutableSegment($start);
        $node = $draft->add(NodeType::SimpleCommand, new SourceRange($start, $start), null);

        return new SimpleCommandDraft($toParse, SimpleCommandProgress::startAt($node, $start), false);
    }
}
