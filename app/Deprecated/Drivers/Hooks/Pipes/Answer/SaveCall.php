<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Agents\Commands\SaveHookCall\SaveHookCallCommand;
use App\Agents\Models\PendingAgentMessage;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Drivers\Hooks\CallStages\RenderedCall;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\Pipelines\ReplyHookPipeline;
use App\Deprecated\Drivers\Support\Storage\Data\RecordedStepList;
use App\Deprecated\States\Engine\AnsweredStackSave;

/**
 * Saves the stack as the answer left it, records the call with its reply and steps so a retry gets the same bytes,
 * links the two and hands the reply out.
 *
 * @deprecated
 */
final readonly class SaveCall implements Pipe
{
    public function __construct(
        private AnsweredStackSave $stacks,
        private JournalCommandDispatcher $commands,
    ) {}

    public function handle(RenderedCall $rendered): DriverReply
    {
        $hookReply = $rendered->hookReply;
        $hook = $rendered->call->identity;
        $waitingMessageIds = $this->acknowledgeReceipts($rendered);
        $recordedAs = $rendered->reply->recordedAs($hookReply->decision->replyType());

        $this->stacks->save($rendered->record, $hookReply->stack->records());

        $steps = RecordedStepList::of($hookReply->steps);

        $command = new SaveHookCallCommand(
            $rendered->record->id,
            $hook->agentId,
            $hook->sessionId,
            $hook->hookId,
            inputDigest: $hook->inputDigest,
            reply: $recordedAs,
            steps: $steps,
            waitingMessageIds: $waitingMessageIds,
            contextPercent: $hook->contextPercent,
        );

        $this->commands->run(ReplyHookPipeline::WORK, $command);

        return $rendered->reply;
    }

    /**
     * Acknowledges on the stack each context line the reply really holds, before the stack is saved, and answers the
     * waiting messages among them; a replay returns the saved reply and never reaches here, so nothing settles twice.
     *
     * @return list<string>
     */
    private function acknowledgeReceipts(RenderedCall $rendered): array
    {
        $hookReply = $rendered->hookReply;
        $waitingMessageIds = [];

        foreach ($hookReply->receiptKeysHeldBy($rendered->reply->stdout) as $receiptKey) {
            $hookReply->stack->acknowledgeContextLine($receiptKey);
            $waitingMessageId = PendingAgentMessage::resolveIdInReceipt($receiptKey);

            if ($waitingMessageId->isDefined()) {
                $waitingMessageIds[] = $waitingMessageId->get();
            }
        }

        return $waitingMessageIds;
    }
}
