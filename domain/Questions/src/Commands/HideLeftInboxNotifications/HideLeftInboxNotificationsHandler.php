<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\HideLeftInboxNotifications;

use App\Bus\Attributes\QueriesModelDirectly;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Models\Question;

#[QueriesModelDirectly]
final readonly class HideLeftInboxNotificationsHandler extends QuestionCommandHandler
{
    public function __construct(private NotificationServiceContract $notifications) {}

    public function handle(HideLeftInboxNotificationsCommand $command): int
    {
        $recipient = $command->recipient;

        $questions = Question::query()->ofInbox($command->inboxId)->withTargetType($recipient->type)
            ->ofTarget($recipient->id)->keys();

        return $this->notifications->cancelTargets(
            QuestionNotificationKey::target(),
            $questions,
            $recipient,
            HideLeftInboxNotificationsCommand::BATCH,
        );
    }
}
