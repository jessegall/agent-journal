<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Agents\Contracts\RunningToolTracker;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\WalkedCall;

/**
 * Keeps the tool call the agent's activity line names, by the walked hook and the decision its answer shows. It runs
 * inside the hook's transaction after the replay check, so a replay and a hook that fails change nothing.
 */
final readonly class RecordRunningTool implements Pipe
{
    public function __construct(private RunningToolTracker $tools) {}

    public function handle(WalkedCall $walked): WalkedCall
    {
        $walked->recordTool($this->tools);

        return $walked;
    }
}
