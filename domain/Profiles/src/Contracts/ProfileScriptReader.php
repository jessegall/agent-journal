<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Deprecated\Sessions\Exceptions\ProfileMissing;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Scripts\Dtos\CompiledSource;

/**
 * Reads the script a profile revision runs, for the Core areas that run it.
 *
 * @deprecated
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
