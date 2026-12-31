<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;

/**
 * What a chat says above its messages, with the command or the button that solves it.
 */
final class ChatNotice extends JournalDto
{
    /**
     * @param  string  $text
     * @param  Option<string>  $command  what the user runs in a terminal
     * @param  Option<PageActionData>  $action  what the user presses in the chat
     * @param  Option<string>  $detail  what the user compares before that, such as a code
     * @param  Option<PageActionData>  $refusal  what the user presses to refuse it
     * @param  bool  $isBusy  whether what the button started is still on its way
     * @param  Option<string>  $blocker  why a button is not there
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $command = new None(),
        public readonly Option $action = new None(),
        public readonly Option $detail = new None(),
        public readonly Option $refusal = new None(),
        public readonly bool $isBusy = false,
        public readonly Option $blocker = new None(),
    ) {}
}
