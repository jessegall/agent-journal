<?php

declare(strict_types=1);

namespace Domain\Tags\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
use App\Engine\Search\SearchHit;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageLinkData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageReader;
use Domain\Tags\Data\TagGroupData;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Dto\TagUse;
use Domain\Tags\Events\TagEvent;
use Domain\Tags\Http\Requests\TagRequest;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TagContentReader;
use Domain\Tags\Support\TaggableTypeReader;
use Domain\Tags\Support\TagUseReader;
use Override;

/**
 * Reads the records with a tag that a viewer sees: the newest of each sort by number, with how many there are.
 *
 * @implements PageReader<list<TagGroupData>>
 */
final readonly class TagGroupReader implements PageReader
{
    /**
     * How many records of each sort stand on the page of a tag.
     */
    private const int SHOWN_LIMIT = 8;

    public function __construct(
        private TaggableTypeReader $types,
        private TagUseReader $uses,
        private TagContentReader $content,
        private ReloadSignalReader $signals,
        private TagRequest $request,
        private CurrentActor $viewer,
    ) {}

    /**
     * A group for each sort the viewer finds with the tag.
     *
     * @return list<TagGroupData>
     */
    #[Override]
    public function read(): array
    {
        $tag = $this->request->record();
        $viewer = $this->viewer->actor();
        $use = $this->useOf($tag, $viewer);
        $groups = [];

        foreach ($this->usedTypes($tag, $viewer) as $type) {
            $groups[] = $this->groupOf($tag, $type, $use->countOf($type), $viewer);
        }

        return $groups;
    }

    /**
     * The broadcasts that change what stands on the page of a tag: those of the tag, such as a record that gets it, and
     * those of the records shown there.
     *
     * @return list<array{broadcastName: string}>
     */
    #[Override]
    public function reloadSignals(): array
    {
        $tag = $this->request->record();
        $viewer = $this->viewer->actor();
        $types = $this->usedTypes($tag, $viewer);
        $hits = array_merge(...array_map($this->hitsOf($tag, ?, $viewer), $types));

        $events = [
            DataResolver::broadcastNameAt(TagEvent::class, RecordReference::of($tag)),
            ...DataResolver::broadcastNamesAt(
                $this->signals->signalsOf(...array_column($types, 'model')),
                array_column($hits, 'record'),
            ),
        ];

        return array_map(static fn (string $event): array => ['broadcastName' => $event], $events);
    }

    /**
     * The sorts of which the viewer finds a record with the tag.
     *
     * @param  Tag  $tag
     * @param  Actor  $viewer
     * @return list<TaggableType>
     */
    private function usedTypes(Tag $tag, Actor $viewer): array
    {
        $use = $this->useOf($tag, $viewer);

        return array_values(array_filter(
            $this->types->all(),
            static fn (TaggableType $type): bool => $use->countOf($type) > 0,
        ));
    }

    /**
     * How often the tag is used among what the viewer finds, read once for a page.
     */
    private function useOf(Tag $tag, Actor $viewer): TagUse
    {
        return once(
            fn (): TagUse => $this->uses->useOf([$tag->id], $viewer)[$tag->id] ?? new TagUse($tag->id, []),
        );
    }

    /**
     * The newest records of the sort with the tag, read once for a page.
     *
     * @param  Tag  $tag
     * @param  TaggableType  $type
     * @param  Actor  $viewer
     * @return list<SearchHit>
     */
    private function hitsOf(Tag $tag, TaggableType $type, Actor $viewer): array
    {
        return once(fn (): array => $this->content->hitsOf($tag->id, $type, $viewer, self::SHOWN_LIMIT));
    }

    /**
     * The newest records of the sort with the tag, and the way to all of them when there are more.
     */
    private function groupOf(Tag $tag, TaggableType $type, int $count, Actor $viewer): TagGroupData
    {
        $lines = array_values(ReaderLineData::collect($this->hitsOf($tag, $type, $viewer)));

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
}
