<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;

/**
 * The pin and close actions of a docked card, which its card and its menu both offer; none for a viewer who only reads
 * along in the chat.
 */
final class DockItemActionPair extends JournalDto
{
    /**
     * @param  Option<PageActionData>  $pin
     * @param  Option<PageActionData>  $close
     */
    public function __construct(
        public readonly Option $pin,
        public readonly Option $close,
    ) {}
}
