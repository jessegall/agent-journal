<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Profiles\ProfileKey;

final readonly class ProfileDraftChanged implements ClientUpdate, ProfileEvent
{
    use DefersUntilCommit;

    public function __construct(public ProfileKey $profileKey, public int $workingVersion, public int $savedRevision) {}
}
