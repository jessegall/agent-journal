<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\AutomationDraft;
use Override;

/**
 * A draft is gone: it was deleted, or it became an automation.
 */
final readonly class AutomationDraftDeleted implements AutomationDraftEvent, RecordDeletedEvent
{
    public function __construct(public string $draftId, public string $place) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(AutomationDraft::class, $this->draftId);
    }
}
