<?php

declare(strict_types=1);

namespace Domain\Scripts\Listeners;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use Domain\Scripts\Events\ScriptEditorRemoved;

/**
 * Retires the agent of a removed script editor in the removal's own transaction, which also takes it out of its chat.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class RetireEditorAgent implements TransactionResultListener
{
    public function handle(ScriptEditorRemoved $removed): RetireAgentCommand
    {
        return new RetireAgentCommand($removed->agentId);
    }
}
