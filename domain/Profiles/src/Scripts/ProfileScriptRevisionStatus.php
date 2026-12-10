<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Scripts\Contracts\ScriptRevisionStatus;

/** Rejects rehearsals of a profile revision once its owner retires it. 
 * @deprecated
 */
final readonly class ProfileScriptRevisionStatus implements ScriptRevisionStatus
{
    public function isRetired(string $key, int $revision): bool
    {
        $profileKey = StartProfileKey::fromString($key);
        $profile = KeyedProfileResolver::withKey($profileKey)->resolve();

        return $profile->isRevisionRetired($revision);
    }
}
