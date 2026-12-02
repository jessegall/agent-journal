<?php

declare(strict_types=1);

namespace Domain\Questions\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Notifications\Contracts\NotificationDelivery;
use App\Notifications\Data\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;
use Domain\Questions\Data\QuestionNotificationKeys;
use Domain\Questions\Events\QuestionAsked;

/**
 * A question asked of an actor becomes one notification for that actor alone.
 */
#[InCommandTransaction]
final readonly class NotifyQuestionTarget implements Listener
{
    public function __construct(private NotificationDelivery $delivery) {}

    public function handle(QuestionAsked $event): void
    {
        $occurrenceKey = QuestionNotificationKeys::occurrenceKey($event->questionId);

        $this->delivery->deliver(
            $occurrenceKey,
            NotificationSourceType::Question,
            new NotificationTarget(QuestionNotificationKeys::target(), $event->questionId),
            [$event->target],
        );
    }
}
