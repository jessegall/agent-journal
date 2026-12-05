<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\Data\SourceRange;
use App\Processes\Grammar\SimpleCommandDraft;
use App\Processes\Grammar\SimpleCommandProgress;
use App\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Shell\Enums\NodeType;

/**
 * Opens the node of a simple command at the cursor and counts it as an executable segment.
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
