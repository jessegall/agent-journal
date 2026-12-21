<?php

declare(strict_types=1);

namespace Domain\Reminders\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Reminders\Models\Reminder;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Tells the one who set a reminder that it is due: an agent in its chat, which starts it when it is idle, and a user as
 * a notification.
 */
final readonly class TellOfReminder implements Job
{
    public function __construct(public string $reminderId) {}

    /**
     * Tells it; nothing for a reminder that is gone.
     */
    public function handle(
        AgentsApi $agents,
        NotificationsApi $notifications,
        Dispatcher $jobs,
        CurrentActor $current,
    ): void {
        foreach (Reminder::query()->whereKey($this->reminderId)->option() as $reminder) {
            $isAgent = $agents->findMany(AgentFilters::forActors($reminder->actor_id))->isNotEmpty();

            if (! $isAgent) {
                $current->actingAs($reminder->actor_id, static function () use ($notifications, $reminder): void {
                    $notifications->create(__('reminders.due.title'), $reminder->title, $reminder->actor_id);
                });

                return;
            }

            foreach ($agents->userChatOf($reminder->actor_id) as $chatId) {
                $jobs->dispatch(new ReplyToNotice($reminder->actor_id, $chatId, self::noticeOf($reminder)));
            }
        }
    }

    /**
     * What the agent reads.
     */
    private static function noticeOf(Reminder $reminder): string
    {
        return __('reminders.prompts.due', ['number' => $reminder->number, 'title' => $reminder->title]);
    }
}
