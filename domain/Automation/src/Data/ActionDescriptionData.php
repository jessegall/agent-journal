<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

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
     */
    public function __construct(
        public readonly string $label,
        public readonly string $doneLabel,
        public readonly bool $needsText,
        public readonly bool $namesRecipient = false,
        public readonly Option $assigneeField = new None(),
    ) {}
}
