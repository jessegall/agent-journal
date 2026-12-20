<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Says in one line which records the conversation of an inbox is about; one that is only mentioned in it is left out.
 */
final readonly class LinkedRecordWriter
{
    public function __construct(private LinkReader $links, private RecordTypeRegistry $records) {}

    /**
     * The line naming each record the inbox is about; none for an inbox about none. A record that is deleted, or
     * whose domain is off, is left out; its link stays for when the domain is on again.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function lineOf(string $inboxId): Option
    {
        $inbox = RecordReference::to(Inbox::class, $inboxId);
        $names = array_map(self::nameOf(...), $this->records->findRecords($this->links->subjectsOf($inbox)));

        if ($names === []) {
            return None::create();
        }

        return new Some(__('agents.messages.linked_record.line_of', ['value' => implode(' and ', $names)]));
    }

    /**
     * The record's type and id, with its label when it is listed.
     */
    private static function nameOf(RootModel $record): string
    {
        $reference = RecordReference::of($record);
        $name = "{$reference->type} {$reference->id}";

        if ($record instanceof ListedRecord) {
            $label = $record->toListItem()->label;

            return "{$name} \"{$label}\"";
        }

        return $name;
    }
}
