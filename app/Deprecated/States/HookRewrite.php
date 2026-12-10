<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Inputs\ShellCommandRequested;
use App\Deprecated\Bus\Results\ChildCommandDeclaration;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\Processes\Contracts\ShellCommandParser;
use App\Deprecated\States\Exceptions\RepeatedCommandRewrite;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\HookReply;

/**
 * Answers a shell command, and when a state rewrites it, walks the replacement once more on the stack the rewrite left.
 * A refused replacement leaves the stack as it was before the rewrite; a second rewrite is an error.
 *
 * @deprecated
 */
final readonly class HookRewrite
{
    public function __construct(
        private ShellCommandParser $parser,
        private AgentTextRenderer $texts,
        private ChildCommandDeclaration $children,
    ) {}

    public function reply(
        AgentStack $stack,
        ShellCommandRequested $input,
        NativeHookObservation|null $observation = null,
    ): HookReply {
        $first = $stack->reply($input, $this->texts, $this->children->declare(...), $observation);

        if (! $first->isRewrite()) {
            return $first;
        }

        return $this->replyToRewrittenCommand($stack, $input, $first);
    }

    private function replyToRewrittenCommand(AgentStack $stack, ShellCommandRequested $input, HookReply $first): HookReply
    {
        $line = $first->decision->replacementLine();
        $replacement = $input->replacedBy($this->parser->parse($line, $input->command->dialect));
        $second = $first->stack->reply($replacement, $this->texts, $this->children->declare(...));

        if ($second->isRewrite()) {
            throw RepeatedCommandRewrite::for($line, $second->decision->replacementLine());
        }

        if ($second->isAllowed()) {
            return $first->acceptedWith($second);
        }

        return $second->refusedOn($stack, $first);
    }
}
