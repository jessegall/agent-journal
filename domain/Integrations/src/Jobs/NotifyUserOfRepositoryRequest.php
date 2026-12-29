<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\NotificationsDomain;

/**
 * Notifies a user that somebody asks for their account, with the way to the page where they answer.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(NotificationsDomain::class)]
final readonly class NotifyUserOfRepositoryRequest implements Job
{
    public function __construct(public string $requestId) {}

    /**
     * Sends it to the user of the account.
     */
    public function handle(NotificationsApi $notifications, ActorNameReader $names): void
    {
        foreach (RepositoryRequest::findById($this->requestId) as $request) {
            $title = __('integrations.repository_request.asked', ['name' => $names->nameOrGone($request->actor_id)]);

            $repositories = implode(', ', array_map(
                static fn (RequestedRepositoryData $waiting): string => $waiting->repository,
                $request->waitingRepositories(),
            ));

            $text = __('integrations.repository_request.notice', [
                'repositories' => $repositories,
                'href' => route('integrations.show', ['integration' => $request->account_id]),
            ]);

            $notifications->create($title, $text, $request->account->owner_actor_id);
        }
    }
}
