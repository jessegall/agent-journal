<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\HideLeftInboxNotifications;

use App\Actors\ActorReference;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Dtos\QuestionNotificationKeys;
use Domain\Questions\Models\Question;

final readonly class HideLeftInboxNotificationsHandler extends QuestionCommandHandler
{
    public function __construct(private NotificationServiceContract $notifications) {}

    public function handle(HideLeftInboxNotificationsCommand $command): int
    {
        $recipient = ActorReference::fromStored($command->recipientType, $command->recipientId);

        $questions = Question::query()->ofInbox($command->inboxId)->withTargetType($recipient->type)
            ->ofTarget($recipient->id)->keys();

        return $this->notifications->cancelTargets(
            QuestionNotificationKeys::target(),
            $questions,
            $recipient,
            HideLeftInboxNotificationsCommand::BATCH,
        );
    }
}
