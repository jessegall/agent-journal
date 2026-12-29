<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\NotificationsDomain;

/**
 * Notifies the user of an account that its key ends soon, with the way to its page.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(NotificationsDomain::class)]
final readonly class NotifyUserOfKeyEnd implements Job
{
    public function __construct(public string $accountId) {}

    /**
     * Sends it to the user of the account; nothing once its key has no end any more.
     */
    public function handle(NotificationsApi $notifications, CurrentActor $current): void
    {
        foreach (IntegrationAccount::findById($this->accountId) as $account) {
            foreach ($account->keyEnd() as $end) {
                $href = route('integrations.show', ['integration' => $account->id]);

                $text = __('integrations.key_end.text', [
                    'end' => $end->line(),
                    'href' => $href,
                ]);

                $title = $end->titleFor($account->title());

                $current->actingAsJournal(
                    static fn () => $notifications->create($title, $text, $account->owner_actor_id),
                );
            }
        }
    }
}
