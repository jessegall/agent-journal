<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RevokeProfiles;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;

/**
 * The owner retires profiles: new starts can no longer choose them, while their keys and revisions stay readable.
 * The result is how many profiles were retired.
 *
 * @extends ProfileCommand<int>
 */
#[HandledBy(RevokeProfilesHandler::class)]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class RevokeProfilesCommand extends ProfileCommand
{
    /**
     * @param  list<StartProfileKey>  $keys
     */
    public function __construct(
        public array $keys,
    ) {}
}
