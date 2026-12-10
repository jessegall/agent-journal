<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Agents\Commands\RecordRunningTool\RecordRunningToolCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Drivers\Hooks\CallStages\WalkedCall;
use App\Deprecated\Drivers\Hooks\Pipelines\ReplyHookPipeline;

/**
 * Keeps the tool call the agent's activity line names, by the walked hook and the decision its answer shows. It runs
 * inside the hook's transaction after the replay check, so a replay and a hook that fails change nothing.
 *
 * @deprecated
 */
final readonly class RecordRunningTool implements Pipe
{
    public function __construct(private JournalCommandDispatcher $commands) {}

    public function handle(WalkedCall $walked): WalkedCall
    {
        $change = $walked->runningToolChange();

        if ($change->isDefined()) {
            $agentId = $walked->call->target->agentId;

            $this->commands->run(ReplyHookPipeline::WORK, new RecordRunningToolCommand($agentId, $change->get()));
        }

        return $walked;
    }
}
