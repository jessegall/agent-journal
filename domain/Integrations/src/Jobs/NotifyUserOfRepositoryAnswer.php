<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\NotificationsDomain;

/**
 * Notifies the user who asked for the account of somebody else what that user answered.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(NotificationsDomain::class)]
final readonly class NotifyUserOfRepositoryAnswer implements Job
{
    public function __construct(public string $requestId) {}

    /**
     * Sends it to who asked; nothing when an agent was refused, as its chat holds the answer.
     */
    public function handle(NotificationsApi $notifications, ActorNameReader $names): void
    {
        foreach (RepositoryRequest::findById($this->requestId) as $request) {
            if ($request->is_for_others) {
                $title = __('integrations.repository_request.told', [
                    'name' => $names->nameOrGone($request->account->owner_actor_id),
                ]);

                $notifications->create($title, $request->answerText(), $request->actor_id);
            }
        }
    }
}
