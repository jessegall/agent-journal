<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use App\Deprecated\Sessions\Support\StartProfileKey;

/**
 * A profile's shared draft changed: only the script editor open on that profile reads its script again.
 *
 * @deprecated
 */
final readonly class ProfileDraftChanged implements LiveValueChanged, ProfileEvent
{
    public function __construct(public StartProfileKey $profileKey, public int $workingVersion, public int $savedRevision) {}

    public function eventName(): string
    {
        return PageData::ProfileScript->eventNameFor($this->profileKey->key);
    }

    /**
     * @return array<string, never>
     */
    public function deliveredProps(): array
    {
        return [];
    }
}
