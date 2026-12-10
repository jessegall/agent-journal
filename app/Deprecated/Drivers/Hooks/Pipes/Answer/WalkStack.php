<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Inputs\ShellCommandRequested;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Results\ChildCommandDeclaration;
use App\Deprecated\Drivers\Hooks\CallStages\RestoredCall;
use App\Deprecated\Drivers\Hooks\CallStages\WalkedCall;
use App\Deprecated\Drivers\Hooks\ContextBudget;
use App\Deprecated\States\HookReply;
use App\Deprecated\States\HookRewrite;

/**
 * Walks the restored stack and settles what the driver accepts; a shell line walks with its rewrite.
 *
 * @deprecated
 */
final readonly class WalkStack implements Pipe
{
    public function __construct(
        private HookRewrite $rewrite,
        private AgentTextRenderer $texts,
        private ContextBudget $budget,
        private ChildCommandDeclaration $children,
    ) {}

    public function handle(RestoredCall $restored): WalkedCall
    {
        return $restored->walked($this->replyOf($restored)->withOptionalContextWithin($this->budget, $this->texts));
    }

    private function replyOf(RestoredCall $restored): HookReply
    {
        $input = $restored->call->input;
        $capabilities = $restored->call->capabilities;
        $stack = $restored->stackBefore;
        $observation = $restored->call->observation;

        if (! $this->isShellCommandRequested($input)) {
            $reply = $stack->reply($input, $this->texts, $this->children->declare(...), $observation);

            return $capabilities->finalReply($reply, $stack);
        }

        return $capabilities->finalReply($this->rewrite->reply($stack, $input, $observation), $stack);
    }

    /** @phpstan-assert-if-true ShellCommandRequested $input */
    private function isShellCommandRequested(mixed $input): bool
    {
        return $input instanceof ShellCommandRequested;
    }
}
