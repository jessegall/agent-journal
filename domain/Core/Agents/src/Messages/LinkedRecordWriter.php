<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Domains\RootModel;
use App\Engine\Records\LinkReader;
use App\Engine\Records\Models\Link;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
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
    public function __construct(private LinkReader $links, private RecordTypeRegistry $types) {}

    /**
     * The line naming each record the inbox is linked to; empty for an inbox linked to none.
     */
    public function lineOf(Inbox $inbox): string
    {
        $names = [];

        foreach ($this->links->of(RecordReference::of($inbox)) as $link) {
            foreach ($this->nameOf(self::recordBeside($inbox, $link)) as $name) {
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
     * The record by its type, its id and its name; none once it is deleted.
     *
     * @param  RecordReference  $reference
     * @return Option<string>
     */
    private function nameOf(RecordReference $reference): Option
    {
        $record = $this->types->classOf($reference->type)::query()->find($reference->id);

        if (! $record instanceof RootModel) {
            return None::create();
        }

        $label = $record instanceof ListedRecord ? " \"{$record->toListItem()->label}\"" : '';

        return new Some("{$reference->type} {$reference->id}{$label}");
    }
}
