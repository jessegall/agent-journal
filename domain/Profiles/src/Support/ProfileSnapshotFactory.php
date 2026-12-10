<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Deprecated\Sessions\Data\ProfileSnapshot;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Models\ProfileRevision;

/**
 * How a profile revision becomes the snapshot of its profile; kept out of the exported value.
 *
 * @deprecated
 */
final readonly class ProfileSnapshotFactory
{
    /**
     * A profile revision as the snapshot of the profile it belongs to.
     */
    public static function of(ProfileRevision $revision, StartProfileKey $key): ProfileSnapshot
    {
        $revisionResource = $revision->asResource();

        return ProfileSnapshot::from([
            'key' => $key,
            'revision' => $revisionResource->revision,
            'content' => [
                'instructions' => $revisionResource->instructions,
                'preferredTier' => $revisionResource->preferredTier,
                'start' => $revision->start_policy,
                'authorization' => $revision->authorization,
                'driverDefaults' => $revision->driverDefaults(),
            ],
        ]);
    }
}
