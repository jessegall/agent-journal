<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Actors\Contracts\AgentTexts;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\RestoredCall;
use App\Drivers\Hooks\CallStages\WalkedCall;
use App\Drivers\Hooks\ContextBudget;
use App\States\HookAnswer;
use App\States\HookRewrite;
use App\Support\Inputs\ShellCommandRequested;

/**
 * Walks the restored stack and settles what the driver accepts; a shell line walks with its rewrite.
 */
final readonly class WalkStack implements Pipe
{
    public function __construct(
        private HookRewrite $rewrite,
        private AgentTexts $texts,
        private ContextBudget $budget,
    ) {}

    public function handle(RestoredCall $restored): WalkedCall
    {
        return $restored->walked($this->answerOf($restored)->withOptionalContextWithin($this->budget, $this->texts));
    }

    private function answerOf(RestoredCall $restored): HookAnswer
    {
        $input = $restored->call->input;
        $capabilities = $restored->call->capabilities;
        $stack = $restored->stackBefore;

        if (! $input instanceof ShellCommandRequested) {
            return $capabilities->finalAnswer($stack->answer($input, $this->texts), $stack);
        }

        return $capabilities->finalAnswer($this->rewrite->answer($stack, $input), $stack);
    }
}
