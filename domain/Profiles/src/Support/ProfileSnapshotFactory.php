<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Profiles\Data\ProfileSnapshot;
use Domain\Profiles\Models\ProfileRevision;
use App\Profiles\ProfileKey;

/**
 * How a profile revision becomes the snapshot of its profile; kept out of the exported value.
 */
final readonly class ProfileSnapshotFactory
{
    /**
     * A profile revision as the snapshot of the profile it belongs to.
     */
    public static function of(ProfileRevision $revision, ProfileKey $key): ProfileSnapshot
    {
        $revisionResource = $revision->asResource();

        return ProfileSnapshot::from([
            'key' => $key,
            'revision' => $revisionResource->revision,
            'content' => [
                'base' => $revision->base,
                'instructions' => $revisionResource->instructions,
                'preferredTier' => $revisionResource->preferredTier,
                'start' => $revision->start_policy,
                'authorization' => $revision->authorization,
                'driverDefaults' => $revision->driverDefaults(),
            ],
        ]);
    }
}
