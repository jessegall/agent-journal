<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\ViewerOnlyRecord;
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
     * The reference of each record the inbox is about, other inboxes left out; none for an inbox about none. A record that is deleted, or
     * whose domain is off, is left out; its link stays for when the domain is on again.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function referencesOf(string $inboxId): Option
    {
        $inbox = RecordReference::to(Inbox::class, $inboxId);
        $records = $this->records->findRecords($this->links->subjectsOf($inbox));

        $references = array_map(
            self::nameOf(...),
            array_filter($records, self::isNamed(...)),
        );

        return Option::when($references !== [], static fn (): string => implode(', ', $references));
    }

    /**
     * Whether the line names the record: not the inbox, and not one only its viewers may see, as the line reaches more.
     */
    private static function isNamed(RootModel $record): bool
    {
        return ! $record instanceof Inbox && ! $record instanceof ViewerOnlyRecord;
    }

    /**
     * The reference of the record, with its label when it is listed.
     */
    private static function nameOf(RootModel $record): string
    {
        $reference = RecordReference::of($record)->toText();

        if ($record instanceof ListedRecord) {
            return "{$reference} \"{$record->toListItem()->label}\"";
        }

        return $reference;
    }
}
