<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;

/**
 * A record a viewer may read, as a line of the chat names it.
 */
final class ReportedRecord extends JournalDto
{
    /**
     * @param  string  $name
     * @param  Option<PageActionData>  $action  what opens it; none for a record without a page
     */
    public function __construct(public readonly string $name, public readonly Option $action = new None()) {}
}
