<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use Domain\Tags\Commands\UntagRecords\UntagRecordsCommand;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tag of a record: its name, its page and the address that takes it off.
 */
#[TypeScript]
final class TagLinkData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $href,
        public readonly string $removeHref,
    ) {}

    /**
     * The tag as it stands on the record.
     */
    public static function on(Tag $tag, RecordReference $record): self
    {
        $removeHref = ReaderActionAddress::withoutRecord(UntagRecordsCommand::class, [
            ...ReaderActionAddress::QUIET,
            'records' => [$record->toText()],
            'names' => [$tag->name],
        ]);

        return new self($tag->id, $tag->name, route('tags.show', $tag->id), $removeHref);
    }
}
