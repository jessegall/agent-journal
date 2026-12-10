<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use Domain\Profiles\Concerns\ChangesProfileList;

/**
 * A profile is back in new starts, under its label and description.
 *
 * @deprecated
 */
final readonly class ProfileActivated implements ClientUpdate, ListSubjectFact, ProfileEvent
{
    use ChangesProfileList;

    public function __construct(public string $profileId) {}
}
