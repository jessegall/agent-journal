<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;

/**
 * An action in the words a user chooses it by and reads that it was done.
 */
final class ActionDescriptionData extends JournalData
{
    /**
     * @param  string  $label
     * @param  string  $doneLabel  what a run says once it did the action
     * @param  bool  $needsText  whether it does nothing without a text of its own
     * @param  bool  $namesRecipient  whether the work is for one fixed actor
     * @param  Option<string>  $assigneeField  the input field that names an assignee, when the action assigns work
     * @param  Icon  $icon
     * @param  bool  $sendsToChat  whether its input can name another chat to write in
     * @param  Option<string>  $outsideLabel  what it does outside its chat; none for one that stays in it
     * @param  array<string, string>  $joints  the word before the value of a field, such as by, by the name of the field
     */
    public function __construct(
        public readonly string $label,
        public readonly string $doneLabel,
        public readonly bool $needsText,
        public readonly bool $namesRecipient = false,
        public readonly Option $assigneeField = new None(),
        public readonly Icon $icon = Icon::Effort,
        public readonly bool $sendsToChat = false,
        public readonly Option $outsideLabel = new None(),
        public readonly array $joints = [],
    ) {}
}
