<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Profiles\Concerns\ChangesProfileList;

/**
 * A profile was retired.
 *
 * @deprecated
 */
final readonly class ProfileRetired implements ClientUpdate, ListSubjectFact, ProfileEvent
{
    use ChangesProfileList;

    public function __construct(
        public string $profileId,
    ) {}
}
