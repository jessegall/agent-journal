<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Inputs\ShellCommandRequested;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\RestoredCall;
use App\Drivers\Hooks\CallStages\WalkedCall;
use App\Drivers\Hooks\ContextBudget;
use App\States\HookReply;
use App\States\HookRewrite;

/**
 * Walks the restored stack and settles what the driver accepts; a shell line walks with its rewrite.
 */
final readonly class WalkStack implements Pipe
{
    public function __construct(
        private HookRewrite $rewrite,
        private AgentTextRenderer $texts,
        private ContextBudget $budget,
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
            return $capabilities->finalReply($stack->reply($input, $this->texts, $observation), $stack);
        }

        return $capabilities->finalReply($this->rewrite->reply($stack, $input, $observation), $stack);
    }

    /** @phpstan-assert-if-true ShellCommandRequested $input */
    private function isShellCommandRequested(mixed $input): bool
    {
        return $input instanceof ShellCommandRequested;
    }
}
