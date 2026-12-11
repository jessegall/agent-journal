<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorActivity;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;

/**
 * Writes what an actor did, such as saving a memory, as a mark in the chat the actor's newest run works for.
 */
final readonly class MarkActorActivity
{
    public function __construct(private ChatStore $chats) {}

    /**
     * Creates the activity's mark in the actor's chat; an actor working in no chat gets none.
     */
    public function handle(ActorActivity $activity): void
    {
        $actorId = $activity->actorId();

        foreach ($this->chats->chatOfActorRun($actorId) as $inboxId) {
            $line = $activity->activityLine();
            $icon = $activity->activityIcon();
            $details = $activity->activityDetails();
            $mark = new CreateChatMarkData($inboxId, ChatMarkType::Activity, $line, $icon, $details);
            $this->chats->createMark($actorId, $mark);
        }
    }
}
