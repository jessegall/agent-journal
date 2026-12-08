<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Http\Navigation\Contracts\ClientUpdate;
use App\Sessions\Support\StartProfileKey;

final readonly class ProfileDraftChanged implements ClientUpdate, ProfileEvent
{
    public function __construct(public StartProfileKey $profileKey, public int $workingVersion, public int $savedRevision) {}
}
