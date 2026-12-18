<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(CreateChatMarkCommand::class)]
final readonly class CreateChatMarkHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run, private InboxesApi $inboxes) {}

    /**
     * Creates the chat mark for the actor.
     *
     * @param  CreateChatMarkCommand  $command
     * @param  Actor  $actor
     * @param  Option<DriverRunHookCall>  $toolCall
     * @param  CreateChatMarkData  $data
     * @return ChatMark
     */
    public function handle(
        CreateChatMarkCommand $command,
        Actor $actor,
        Option $toolCall,
        CreateChatMarkData $data,
    ): ChatMark {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);
        $writer = MarkWriter::from(['runSubject' => $this->run->subject()]);

        return ChatMark::create($actor, $inbox, $writer, $toolCall, $data);
    }
}
