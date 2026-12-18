<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * One entry a release adds or changes: the shipped entry it replaces, if any, and the review of what it saves.
 */
final class CatalogueChange extends JournalDto
{
    /**
     * @param  Option<ToolkitEntry>  $previous
     * @param  EntryReview  $review
     */
    public function __construct(
        public readonly Option $previous,
        public readonly EntryReview $review,
    ) {}

    /**
     * Saves the change: a new shipped entry, or the next revision of the one it replaces.
     */
    public function save(): ToolkitEntry
    {
        foreach ($this->previous as $entry) {
            $entry->releaseRevision($this->review);

            return $entry;
        }

        return ToolkitEntry::create($this->review);
    }
}
