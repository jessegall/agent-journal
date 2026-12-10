<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RevokeProfiles;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\ProfileCommand;

/**
 * The owner retires profiles: new starts can no longer choose them, while their keys and revisions stay readable.
 * The result is how many profiles were retired.
 *
 * @extends ProfileCommand<int>
 *
 * @deprecated
 */
final readonly class RevokeProfilesCommand extends ProfileCommand
{
    /**
     * @param  list<StartProfileKey>  $keys
     */
    public function __construct(
        public array $keys,
    ) {}
}
