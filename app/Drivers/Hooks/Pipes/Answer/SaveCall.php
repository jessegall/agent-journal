<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Agents\Models\PendingAgentMessage;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\RenderedCall;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Models\HookCall;
use App\Drivers\Support\Storage\Data\RecordedStepList;
use App\Records\Models\Link;
use App\Resolvers\Agents\PendingAgentMessageResolver;
use App\States\StateTypeRegistryCache;
use App\Support\Resolver\Attributes\Locked;

/**
 * Saves the stack as the answer left it, records the call with its reply and steps so a retry gets the same bytes,
 * links the two and hands the reply out.
 */
final readonly class SaveCall implements Pipe
{
    /**
     * @param  PendingAgentMessageResolver<PendingAgentMessage>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private PendingAgentMessageResolver $message,

        // ----------[ Dependencies ]----------

        private StateTypeRegistryCache $types,

    ) {}

    public function handle(RenderedCall $rendered): DriverReply
    {
        $hookReply = $rendered->hookReply;

        $this->acknowledgeReceipts($rendered);

        $rendered->record->saveFrames($hookReply->stack->records(), $this->types->ticking());
        $this->recordCall($rendered);

        return $rendered->reply;
    }

    private function acknowledgeReceipts(RenderedCall $rendered): void
    {
        $hookReply = $rendered->hookReply;

        // Only a line the reply really holds is acknowledged, on this same stack before it is saved, and a waiting
        // message is consumed; a replay returns the saved reply and never reaches here, so nothing settles twice.
        foreach ($hookReply->receiptKeysHeldBy($rendered->reply->stdout) as $receiptKey) {
            $hookReply->stack->acknowledgeContextLine($receiptKey);
            $waiting = $this->message->forReceipt($receiptKey)->resolve();

            if ($waiting !== null) {
                $waiting->consume();
            }
        }
    }

    private function recordCall(RenderedCall $rendered): void
    {
        $hookReply = $rendered->hookReply;
        $call = new HookCall();

        $recordedAs = $rendered->reply->recordedAs($hookReply->decision->replyType());
        $recordedSteps = RecordedStepList::of($hookReply->steps);

        $call->recordFor(
            $rendered->call->identity,
            $recordedAs,
            $recordedSteps,
        );

        Link::createForModels($rendered->record, $call);
    }
}
