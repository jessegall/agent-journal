<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderTitlePartData;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tags of a record in the line under its title, with where one more is put on it.
 */
#[TypeScript]
final class TagLineData extends ReaderTitlePartData
{
    /**
     * @param  PageComponentData  $component
     * @param  string  $record  the record, written type:id
     * @param  list<TagLinkData>  $tags
     * @param  string  $addHref
     */
    public function __construct(
        PageComponentData $component,
        public readonly string $record,
        #[DataCollectionOf(TagLinkData::class)]
        public readonly array $tags,
        public readonly string $addHref,
    ) {
        parent::__construct($component);
    }

    /**
     * The tags as they stand on the record.
     *
     * @param  RecordReference  $record
     * @param  list<Tag>  $tags
     * @return self
     */
    public static function on(RecordReference $record, array $tags): self
    {
        return new self(
            PageComponentData::ofPage(self::class, 'components/TagLine'),
            $record->toText(),
            array_map(static fn (Tag $tag): TagLinkData => TagLinkData::on($tag, $record), $tags),
            ReaderActionAddress::withoutRecord(TagRecordsCommand::class, ReaderActionAddress::QUIET),
        );
    }
}
