<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;

/**
 * What the writer of a chat mark gives with it: the safe muted words anyone in the chat sees beside its line, and the
 * private content its dialog opens for whoever may read it.
 */
final readonly class MarkContent
{
    /**
     * @param  array<string, mixed>  $payload  the private content, sealed with the mark; empty for a line of public facts
     * @param  Option<string>  $preview  safe words only, such as a memory's number or a skill's name; none for a bare line
     * @param  Option<RecordReference>  $openedRecord  the record the line opens; none for a line that opens its dialog
     * @param  Option<Icon>  $icon  the icon of the line in place of the action's own; none to keep it
     */
    public function __construct(
        #[KeyedByName('the name of each fact the mark seals')]
        public array $payload = [],
        public Option $preview = new None(),
        public Option $openedRecord = new None(),
        public Option $icon = new None(),
    ) {}
}
