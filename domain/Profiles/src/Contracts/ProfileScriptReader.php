<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use Domain\Scripts\Data\CompiledSource;
use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Support\StartProfileKey;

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
    public function scriptAt(StartProfileKey $key, int $revision): CompiledSource;
}
