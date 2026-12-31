<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Http\Data\PageActionData;

/**
 * What everyone who sees a draft reads of it, with the actions on it.
 */
final readonly class DraftFrame
{
    public function __construct(
        public string $id,
        public int $version,
        public string $chat,
        public string $place,
        public string $leftLabel,
        public string $changeHref,
        public string $moveHref,
        public PageActionData $delete,
    ) {}
}
