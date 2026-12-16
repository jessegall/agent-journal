<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Core\Agents\CurrentInbox;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;

/**
 * Writes what an actor did, such as saving a memory, as a mark in the chat the actor works in.
 */
final readonly class MarkJournalAction implements DisplayOnly
{
    public function __construct(
        private CurrentInbox $inbox,
        private CommandBus $commands,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Creates the activity's mark in the actor's chat; an actor working in no chat gets none.
     */
    public function handle(ActorActivity $activity): void
    {
        foreach ($this->inbox->id()->filter($this->inboxes->exists(...)) as $inboxId) {
            $subject = $activity->activityLine();
            $icon = $activity->activityIcon();
            $details = $activity->activityDetails();

            $data = CreateChatMarkData::from([
                'type' => ChatMarkType::Activity,
                'subject' => $subject,
                'icon' => $icon,
                'details' => $details,
            ]);

            $this->commands->dispatch(
                new CreateChatMarkCommand($inboxId, $data, None::create()),
            );
        }
    }
}
