<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\ChatNoticeChoiceData;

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
     * @param  Option<ChatNoticeChoiceData>  $choice  the dialog that asks the user to choose; none for the line alone
     * @param  Option<CarbonImmutable>  $since  the moment the page writes where the line says :since
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $command = new None(),
        public readonly Option $action = new None(),
        public readonly Option $detail = new None(),
        public readonly Option $refusal = new None(),
        public readonly bool $isBusy = false,
        public readonly Option $blocker = new None(),
        public readonly Option $choice = new None(),
        public readonly Option $since = new None(),
    ) {}

    /**
     * Whether the user can solve it from here: with a command, a button or a choice.
     */
    public function canBeSolved(): bool
    {
        return $this->command->isDefined() || $this->action->isDefined() || $this->choice->isDefined();
    }

    /**
     * The notice as a line alone, for who has nothing to choose.
     */
    public function withoutChoice(): self
    {
        return new self(
            $this->text,
            $this->command,
            $this->action,
            $this->detail,
            $this->refusal,
            $this->isBusy,
            $this->blocker,
            since: $this->since,
        );
    }
}
