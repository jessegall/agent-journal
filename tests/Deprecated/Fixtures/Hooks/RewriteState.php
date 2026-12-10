<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\ShellCommandRequested;

/**
 * A test state that rewrites each line it knows to its replacement and passes on anything else.
 */
final class RewriteState extends AgentState
{
    public int $requestedCount = 0;

    /**
     * @param  array<string, string>  $replacements  a line and the line to run instead
     */
    public function __construct(private readonly array $replacements) {}

    public function onShellCommandRequested(ShellCommandRequested $input): StateReplyDecision
    {
        $this->requestedCount++;
        $replacement = $this->replacements[$input->command->source] ?? null;

        if ($replacement === null) {
            return StateReplyDecision::delegate();
        }

        return StateReplyDecision::rewrite($replacement);
    }

}
