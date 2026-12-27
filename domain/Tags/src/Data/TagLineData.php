<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ReaderTitleExtensionData;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Models\Tag;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tags of a record in the line under its title, with where one more is put on it.
 */
#[TypeScript]
final class TagLineData extends ReaderTitleExtensionData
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
        $component = PageComponentData::ofPage(self::class, 'components/TagLine');
        $links = array_map(TagLinkData::on(?, $record), $tags);
        $addHref = ReaderActionAddress::withoutRecord(TagRecordsCommand::class, ReaderActionAddress::QUIET);

        return new self($component, $record->toText(), $links, $addHref);
    }
}
