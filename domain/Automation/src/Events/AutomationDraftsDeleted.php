<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use App\Engine\Records\Events\RecordsDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\AutomationDraft;
use Override;

/**
 * The drafts of a place are gone, as the place itself is.
 */
final readonly class AutomationDraftsDeleted implements AutomationDraftsEvent, RecordsDeletedEvent
{
    /**
     * @param  list<string>  $draftIds
     * @param  string  $place
     */
    public function __construct(public array $draftIds, public string $place) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecords(): array
    {
        return array_map(RecordReference::to(AutomationDraft::class, ?), $this->draftIds);
    }
}
