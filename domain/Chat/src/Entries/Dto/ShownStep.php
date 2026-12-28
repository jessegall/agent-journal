<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\JournalDto;
use Domain\Chat\Data\ChatEntryData;

/**
 * The line of a step, with the viewers who see it so.
 */
final class ShownStep extends JournalDto
{
    /**
     * @param  non-empty-list<string>  $viewerIds
     * @param  ChatEntryData  $entry
     */
    public function __construct(public readonly array $viewerIds, public readonly ChatEntryData $entry) {}
}
