<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\SimpleCommandDraft;
use App\Deprecated\Processes\Grammar\SimpleCommandProgress;
use App\Deprecated\Processes\Grammar\Syntax\UnsupportedConstructRefusal;
use App\Deprecated\Processes\Grammar\Unparsed\GrammarContext;

/**
 * Finishes a simple command's node with its range, arguments and redirects; a command turned into an array assignment
 * gives way to one Unsupported node, and a command with nothing in it makes the line invalid.
 *
 * @deprecated
 */
final readonly class CloseSimpleCommandNode implements Pipe
{
    public function __construct(private UnsupportedConstructRefusal $unsupported) {}

    /**
     * @throws ShellGrammarStopped
     */
    public function handle(SimpleCommandDraft $command): NodeRead
    {
        $context = $command->toParse->context;
        $segments = $command->segments;

        if ($this->isArrayAssignment($command)) {
            return $this->skipArrayAssignment($command);
        }

        if ($this->hasNoCommandContent($segments, $context)) {
            throw ShellGrammarStopped::invalid(AgentText::of('core.shell.command_missing'), $segments->start);
        }

        $context->draft->finish($segments->node, $segments->range(), $segments->arguments, $segments->redirects);

        return new NodeRead($segments->node);
    }

    private function skipArrayAssignment(SimpleCommandDraft $command): NodeRead
    {
        $context = $command->toParse->context;
        $segments = $command->segments;
        $context->draft->undoExecutableSegmentCount();
        $context->draft->remove($segments->node);

        $reason = AgentText::of('core.shell.array_assignment_unsupported');
        $node = $this->unsupported->skip($context, $reason);

        return new NodeRead($node);
    }

    private function isArrayAssignment(SimpleCommandDraft $command): bool
    {
        return (bool) ($command->isArrayAssignment);
    }

    private function hasNoCommandContent(
        SimpleCommandProgress $segments,
        GrammarContext $context,
    ): bool {
        return $segments->isEmpty() && ! $context->draft->hasChildren($segments->node);
    }
}
