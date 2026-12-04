<?php

declare(strict_types=1);

namespace App\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

final readonly class ProfileDraftChanged implements ClientUpdate, ProfileEvent
{
    use DefersUntilCommit;

    public function __construct(public string $profileKey, public int $workingVersion, public int $savedRevision) {}
}
