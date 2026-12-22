<?php

declare(strict_types=1);

namespace Domain\Reminders\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Reminders\Models\Reminder;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Notifies the one who set a reminder that it is due: an agent in its chat, which starts it when it is idle, and a user
 * as a notification.
 */
final readonly class TellOfReminder implements Job
{
    public function __construct(public string $reminderId) {}

    /**
     * Sends the notice; nothing for a reminder that is gone.
     */
    public function handle(
        AgentsApi $agents,
        InboxesApi $inboxes,
        ActorResolver $actors,
        NotificationsApi $notifications,
        Dispatcher $jobs,
        CurrentActor $current,
    ): void {
        foreach (Reminder::findById($this->reminderId) as $reminder) {
            $isAgent = $agents->findMany(AgentFilters::forActors($reminder->actor_id))->isNotEmpty();

            if (! $isAgent) {
                $current->actingAs($reminder->actor_id, static function () use ($notifications, $reminder): void {
                    $notifications->create(__('reminders.due.title'), $reminder->title, $reminder->actor_id);
                });

                return;
            }

            $filters = InboxFilters::forActor($actors->actorOf($reminder->actor_id))
                ->matching(ArchiveFilter::Active)
                ->withAUser()
                ->limit(1);

            foreach ($inboxes->findMany($filters) as $chat) {
                $jobs->dispatch(new ReplyToNotice($reminder->actor_id, $chat->id, self::noticeOf($reminder)));
            }
        }
    }

    /**
     * What the agent reads.
     */
    private static function noticeOf(Reminder $reminder): string
    {
        return __('reminders.prompts.due', [
            'number' => $reminder->number,
            'title' => $reminder->title,
        ]);
    }
}
