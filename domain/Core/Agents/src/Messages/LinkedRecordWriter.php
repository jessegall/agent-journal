<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\LinkReader;
use App\Engine\Records\Models\Link;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Says in one line which records a chat is linked to, so its agent reads what the chat is about.
 */
final readonly class LinkedRecordWriter
{
    public function __construct(private LinkReader $links, private RecordTypeRegistry $records) {}

    /**
     * The line naming each record the inbox is linked to; none for an inbox linked to none.
     *
     * @param  InboxResource  $inbox
     * @return Option<string>
     */
    public function lineOf(InboxResource $inbox): Option
    {
        $names = [];

        foreach ($this->links->of(RecordReference::to(Inbox::class, $inbox->id)) as $link) {
            foreach ($this->nameOf(self::recordBeside($inbox, $link)) as $name) {
                $names[] = $name;
            }
        }

        if ($names === []) {
            return new None();
        }

        $line = __('agents.messages.linked_record.line_of', ['value' => implode(' and ', $names)]);

        return new Some($line);
    }

    /**
     * The record at the end of the link where the inbox is not.
     */
    private static function recordBeside(InboxResource $inbox, Link $link): RecordReference
    {
        $isInboxSource = $link->source()->is(RecordReference::to(Inbox::class, $inbox->id));

        if ($isInboxSource) {
            return $link->target();
        }

        return $link->source();
    }

    /**
     * The record by its type, its id and its name; none once it is deleted, or while its domain is off, which keeps the
     * link for when the domain is on again.
     *
     * @param  RecordReference  $reference
     * @return Option<string>
     */
    private function nameOf(RecordReference $reference): Option
    {
        foreach ($this->records->findRecord($reference) as $record) {
            return new Some($this->namedOf($reference, $record));
        }

        return None::create();
    }

    /**
     * The record's type and id, with its label when it is listed.
     */
    private function namedOf(RecordReference $reference, RootModel $record): string
    {
        $named = "{$reference->type} {$reference->id}";

        if ($record instanceof ListedRecord) {
            $label = $record->toListItem()->label;

            return "{$named} \"{$label}\"";
        }

        return $named;
    }
}
