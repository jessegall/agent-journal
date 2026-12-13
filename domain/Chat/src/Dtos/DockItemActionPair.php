<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use App\Engine\Data\JournalDto;
use App\Http\Data\PageActionData;

/**
 * The pin and close actions of a docked card, which its card and its menu both offer.
 */
final class DockItemActionPair extends JournalDto
{
    public function __construct(
        public readonly PageActionData $pin,
        public readonly PageActionData $close,
    ) {}
}
