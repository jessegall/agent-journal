<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use Domain\Scripts\Data\CompiledSource;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\ProfileKey;

/**
 * Reads the script a profile revision runs, for the Core areas that run it.
 */
interface ProfileScriptReader
{
    /**
     * The script the profile's revision with this number runs, retired or not; the empty script when it has none.
     *
     * @throws ProfileMissing when no profile has this key
     */
    public function scriptAt(ProfileKey $key, int $revision): CompiledSource;
}
