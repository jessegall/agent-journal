<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * A profile was deleted.
 */
final readonly class ProfileDeleted implements ProfileEvent, RecordDeletedEvent
{
    public function __construct(public string $profileId, public int $number) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Profile::class, $this->profileId);
    }
}
