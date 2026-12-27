<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;

/**
 * The machine's latest run status, preparation output and Stop action in the chat.
 */
final class MachineChatStatus extends JournalDto
{
    /**
     * @param  string  $text
     * @param  Option<string>  $detail
     * @param  Option<PageActionData>  $stop
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $detail = new None(),
        public readonly Option $stop = new None(),
    ) {}
}
