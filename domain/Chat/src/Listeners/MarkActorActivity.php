<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\DriverRunStore;
use Domain\Chat\ChatSubject;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use PhpOption\None;

/**
 * Writes what an actor did, such as saving a memory, as a mark in the chat the actor's newest run works for.
 */
final readonly class MarkActorActivity
{
    public function __construct(private DriverRunStore $runs, private CommandBus $commands) {}

    /**
     * Creates the activity's mark in the actor's chat; an actor working in no chat gets none.
     */
    public function handle(ActorActivity $activity): void
    {
        $authenticatedActorId = $activity->actorId();

        $chat = $this->runs->lastSubjectOf(
            $authenticatedActorId,
            ChatSubject::PREFIX,
        )->flatMap(ChatSubject::chatIdOf(...));

        foreach ($chat as $inboxId) {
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
                new CreateChatMarkCommand($authenticatedActorId, $inboxId, $data, None::create()),
            );
        }
    }
}
