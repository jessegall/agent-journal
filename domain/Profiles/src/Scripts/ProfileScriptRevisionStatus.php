<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Profiles\ProfileKey;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Scripts\Contracts\ScriptRevisionStatus;

/** Rejects rehearsals of a profile revision once its owner retires it. */
final readonly class ProfileScriptRevisionStatus implements ScriptRevisionStatus
{
    public function isRetired(string $key, int $revision): bool
    {
        $profileKey = ProfileKey::fromString($key);
        $profile = ProfileResolver::byKey($profileKey)->one()->resolve();

        return $profile->isRevisionRetired($revision);
    }
}
