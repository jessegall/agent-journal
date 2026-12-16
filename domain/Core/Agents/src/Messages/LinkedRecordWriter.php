<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\LinkReader;
use App\Engine\Records\Models\Link;
use App\Engine\Records\RecordReference;
use App\Http\Menus\VisibleRecordReader;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Says in one line which records a chat is linked to, so its agent reads what the chat is about.
 */
final readonly class LinkedRecordWriter
{
    public function __construct(private LinkReader $links, private VisibleRecordReader $records) {}

    /**
     * The line naming each record the inbox is linked to that the reader may see; empty for an inbox linked to none.
     */
    public function lineOf(Inbox $inbox, Actor $reader): string
    {
        $names = [];

        foreach ($this->links->of(RecordReference::of($inbox)) as $link) {
            foreach ($this->nameOf(self::recordBeside($inbox, $link), $reader) as $name) {
                $names[] = $name;
            }
        }

        if ($names === []) {
            return '';
        }

        return __('agents.messages.linked_record.line_of', ['value' => implode(' and ', $names)]);
    }

    /**
     * The record at the end of the link where the inbox is not.
     */
    private static function recordBeside(Inbox $inbox, Link $link): RecordReference
    {
        $isInboxSource = $link->source()->is(RecordReference::of($inbox));

        if ($isInboxSource) {
            return $link->target();
        }

        return $link->source();
    }

    /**
     * The record by its type, its id and its name; none once it is deleted, while its domain is off, which keeps the
     * link for when the domain is on again, or when the reader may not see it.
     *
     * @param  RecordReference  $reference
     * @param  Actor  $reader
     * @return Option<string>
     */
    private function nameOf(RecordReference $reference, Actor $reader): Option
    {
        foreach ($this->records->find($reference, $reader) as $record) {
            if ($record instanceof RootModel) {
                return new Some($this->namedOf($reference, $record));
            }
        }

        return None::create();
    }

    /**
     * The record's type and id, with its label when it is listed.
     */
    private function namedOf(RecordReference $reference, RootModel $record): string
    {
        $label = $record instanceof ListedRecord ? " \"{$record->toListItem()->label}\"" : '';

        return "{$reference->type} {$reference->id}{$label}";
    }
}
