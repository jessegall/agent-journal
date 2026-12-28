<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Instructions\Models\UserInstruction;
use Override;

/**
 * A piece of instructions was deleted.
 */
final readonly class UserInstructionDeleted implements UserInstructionEvent, RecordDeletedEvent
{
    public function __construct(public string $userInstructionId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(UserInstruction::class, $this->userInstructionId);
    }
}
