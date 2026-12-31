<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Jobs\ShowChatStep;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Contracts\AgentActorType;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Generator;

#[Handles(CreateChatMarkCommand::class)]
final readonly class CreateChatMarkHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run, private AgentActorType $agents) {}

    /**
     * Creates the chat mark for the actor, and sends the line of a step to the open pages.
     *
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @param  Option<DriverRunHookCall>  $toolCall
     * @param  CreateChatMarkData  $data
     * @return Generator<int, BusMessage, mixed, ChatMark>
     */
    public function handle(
        Actor $actor,
        InboxContract $inbox,
        Option $toolCall,
        CreateChatMarkData $data,
    ): Generator {
        $writer = new MarkWriter($actor, $this->agents, $this->run->subject());

        $mark = ChatMark::create($inbox, $writer, $toolCall, $data);

        if ($mark->isStep()) {
            yield new ShowChatStep($mark->inbox_id, $mark->id, $mark->actor_id);
        }

        return $mark;
    }
}
