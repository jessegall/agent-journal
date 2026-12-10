<?php

declare(strict_types=1);

namespace App\Agents\Commands\SaveHookCall;

use App\Agents\Models\AgentStackRecord;
use App\Agents\Models\PendingAgentMessage;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Resolvers\Agents\PendingAgentMessageResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Consumes each waiting message the reply held that is still waiting, records the call and links it to the stack.
 */
final readonly class SaveHookCallHandler implements CommandHandler
{
    /**
     * @param  AgentStackRecordResolver<AgentStackRecord>  $record
     * @param  PendingAgentMessageResolver<Collection<int, PendingAgentMessage>>  $messages
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentStackRecordResolver $record,

        #[Many, Lock]
        private PendingAgentMessageResolver $messages,

    ) {}

    /**
     * @return Generator<int, LinkRecordsCommand, mixed, void>
     */
    public function handle(SaveHookCallCommand $command): Generator
    {
        $stack = $this->record->acrossEveryAgent()->byId($command->stackId)->resolve();
        $waitingMessages = $this->messages->byIds($command->waitingMessageIds)->resolve();

        foreach ($waitingMessages as $message) {
            $message->consume();
        }

        $call = $stack->createHookCall($command->hook(), $command->reply, $command->steps);
        $pair = new RecordPair(RecordIdentity::of($stack), RecordIdentity::of($call));

        yield new LinkRecordsCommand($pair);
    }
}
