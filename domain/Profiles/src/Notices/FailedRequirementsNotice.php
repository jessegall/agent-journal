<?php

declare(strict_types=1);

namespace Domain\Profiles\Notices;

use Domain\Profiles\Resources\ProfileResource;

/**
 * What the owner of a profile reads when one of its agents stopped before its requirements passed.
 */
final readonly class FailedRequirementsNotice
{
    /**
     * The title of the notification, which names the agent.
     */
    public static function titleOf(string $agentName): string
    {
        return __('profiles.notices.failed_requirements.title', ['agent_name' => $agentName]);
    }

    /**
     * The text of the notification, which names the profile and the requirements that did not pass.
     *
     * @param  ProfileResource  $profile
     * @param  list<string>  $requirementNames
     * @return string
     */
    public static function textOf(ProfileResource $profile, array $requirementNames): string
    {
        $requirements = implode(', ', $requirementNames);

        return __('profiles.notices.failed_requirements.text', [
            'profile' => $profile->name,
            'requirements' => $requirements,
        ]);
    }
}
