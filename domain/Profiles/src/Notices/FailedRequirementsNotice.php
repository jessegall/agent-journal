<?php

declare(strict_types=1);

namespace Domain\Profiles\Notices;

use Domain\Notifications\Data\CreateNotificationData;
use Domain\Profiles\Models\Profile;

/**
 * What the owner of a profile reads when one of its agents stopped before its requirements passed.
 */
final readonly class FailedRequirementsNotice
{
    /**
     * The notification, which names the agent and the requirements.
     *
     * @param  list<string>  $requirementNames
     * @return CreateNotificationData
     */
    public static function of(Profile $profile, string $agentName, array $requirementNames): CreateNotificationData
    {
        $requirements = implode(', ', $requirementNames);

        return CreateNotificationData::from([
            'title' => "{$agentName} stopped before its checks passed",
            'text' => "It works by the profile {$profile->name}. Not passed: {$requirements}.",
            'recipient' => $profile->actor_id,
        ]);
    }
}
