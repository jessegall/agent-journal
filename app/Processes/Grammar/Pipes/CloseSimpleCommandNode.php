<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\ShellGrammarStopped;
use App\Processes\Grammar\NodeRead;
use App\Processes\Grammar\SimpleCommandDraft;
use App\Processes\Grammar\Syntax\UnsupportedConstructRefusal;

/**
 * Finishes a simple command's node with its range, arguments and redirects; a command turned into an array assignment
 * gives way to one Unsupported node, and a command with nothing in it makes the line invalid.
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

        if ($command->isArrayAssignment) {
            return $this->skipArrayAssignment($command);
        }

        if ($segments->isEmpty() && ! $context->draft->hasChildren($segments->node)) {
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
        $node = $this->unsupported->skip($context, $reason, null);

        return new NodeRead($node);
    }
}
