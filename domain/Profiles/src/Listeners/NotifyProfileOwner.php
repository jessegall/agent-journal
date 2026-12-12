<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Engine\Actors\ActorNameReader;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\NotificationsApi;
use Domain\Profiles\Events\ProfileRequirementsFailed;
use Domain\Profiles\Models\Profile;

/**
 * Notifies the owner of a profile that one of its agents stopped before its requirements passed.
 */
final readonly class NotifyProfileOwner
{
    public function __construct(private NotificationsApi $notifications, private ActorNameReader $names) {}

    /**
     * Creates the notification, which names the agent and the requirements.
     */
    public function handle(ProfileRequirementsFailed $event): void
    {
        $profile = Profile::query()->findOrFail($event->profileId);
        $agentName = $this->names->namesOf([$event->actorId])[$event->actorId] ?? 'An agent';
        $requirements = implode(', ', $event->requirementNames);

        $data = CreateNotificationData::from([
            'title' => "{$agentName} stopped before its checks passed",
            'text' => "It works by the profile {$profile->name}. Not passed: {$requirements}.",
            'recipient' => $profile->actor_id,
        ]);

        $this->notifications->create($data);
    }
}
