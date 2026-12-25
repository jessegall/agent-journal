<?php

declare(strict_types=1);

namespace Domain\Tags\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Http\Data\PageLinkData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use Domain\Tags\Data\TagGroupData;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Dto\TagUse;
use Domain\Tags\Events\TagEvent;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;
use Domain\Tags\Support\TaggableTypeReader;
use Domain\Tags\Support\TagUseReader;

/**
 * Reads the records with a tag that a viewer sees: the newest of each sort by number, with how many there are.
 */
final readonly class TagGroupReader
{
    /**
     * How many records of each sort stand on the page of a tag.
     */
    private const int SHOWN_LIMIT = 8;

    public function __construct(
        private TaggableTypeReader $types,
        private TagUseReader $uses,
        private RecordTypeRegistry $records,
        private ReloadSignalReader $signals,
    ) {}

    /**
     * A group for each sort the viewer finds with the tag.
     *
     * @param  Tag  $tag
     * @param  Actor  $viewer
     * @return list<TagGroupData>
     */
    public function groupsOf(Tag $tag, Actor $viewer): array
    {
        $use = $this->uses->useOf([$tag->id], $viewer)[$tag->id] ?? new TagUse($tag->id, []);
        $groups = [];

        foreach ($this->types->all() as $type) {
            if ($use->countOf($type) > 0) {
                $groups[] = $this->groupOf($tag, $type, $use->countOf($type), $viewer);
            }
        }

        return $groups;
    }

    /**
     * The event groups that change what stands on the page of a tag.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array
    {
        $models = array_column($this->types->all(), 'model');

        return [TagEvent::class, ...$this->signals->signalsOf(...$models)];
    }

    /**
     * The newest records of the sort with the tag, and the way to all of them when there are more.
     */
    private function groupOf(Tag $tag, TaggableType $type, int $count, Actor $viewer): TagGroupData
    {
        $tagged = TaggedRecord::queryUnder(Tag::query()->whereKey($tag->id))->forType($type->type);

        $newest = $this->records->queryShownTo($type->model, $viewer)
            ->whereIn('id', $tagged->select('record_id'))
            ->scopes(['newestNumberFirst'])
            ->limit(self::SHOWN_LIMIT)
            ->get();

        $lines = $newest->map(self::lineOf(...))->values()->all();

        return TagGroupData::from([
            'section' => ReaderSectionData::withTotal($type->title(), $lines, $count),
            'all' => self::linkToAll($tag, $type, $count),
        ]);
    }

    /**
     * The way to every record of the sort with the tag; none when the page shows them all.
     *
     * @param  Tag  $tag
     * @param  TaggableType  $type
     * @param  int  $count
     * @return Option<PageLinkData>
     */
    private static function linkToAll(Tag $tag, TaggableType $type, int $count): Option
    {
        if ($count <= self::SHOWN_LIMIT) {
            return new None();
        }

        $words = __('tags.reader.all', [
            'count' => $count,
            'list' => $type->title(),
        ]);

        $href = route($type->tags->list, [TagFilterExtension::NAME => $tag->id]);

        return new Some(PageLinkData::of($words, $href, isCurrent: false));
    }

    /**
     * A record as search shows it: its title, a line about it and the way to its page.
     */
    private static function lineOf(RootModel&SearchableRecord $record): ReaderLineData
    {
        $hit = $record->searchHit();

        return ReaderLineData::from([
            'text' => $hit->title,
            'href' => $hit->address,
            ...$hit->line->map(static fn (string $line): array => ['line' => $line])->getOrElse([]),
        ]);
    }
}
