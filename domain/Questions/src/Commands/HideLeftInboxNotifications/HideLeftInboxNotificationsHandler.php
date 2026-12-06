<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\HideLeftInboxNotifications;

use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Support\LeftInboxQuestionQuery;

final readonly class HideLeftInboxNotificationsHandler extends QuestionCommandHandler
{
    public function __construct(
        private NotificationServiceContract $notifications,
        private LeftInboxQuestionQuery $questions,
    ) {}

    public function handle(HideLeftInboxNotificationsCommand $command): int
    {
        $recipient = $command->recipient;

        $questions = $this->questions->keysFor($command->inboxId, $recipient);

        return $this->notifications->cancelTargets(
            QuestionNotificationKey::target(),
            $questions,
            $recipient,
            HideLeftInboxNotificationsCommand::BATCH,
        );
    }
}
