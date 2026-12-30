<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Search\SearchHit;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Dto\TagUse;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Tag;

/**
 * Reads what one tag gathers as an agent reads it: the total of each sort of record, and a page of the newest.
 */
final readonly class TagOverviewReader
{
    /**
     * How many records of each sort a page holds.
     */
    private const int SHOWN_LIMIT = 20;

    /**
     * The most tags named beside a word that is none.
     */
    private const int ALIKE_LIMIT = 10;

    public function __construct(
        private TaggableTypeReader $types,
        private TagUseReader $uses,
        private TagContentReader $content,
    ) {}

    /**
     * The tag the word names with its records by their sort; one sort alone when its type is given.
     *
     * @param  string  $name
     * @param  int  $page
     * @param  Actor  $viewer
     * @param  Option<string>  $type  the type to read alone; none for every sort
     * @return array<string, mixed>
     */
    public function overviewOf(string $name, int $page, Actor $viewer, Option $type = new None()): array
    {
        $tag = Tag::query()->openTo($viewer)->named($name)->option()
            ->getOrCall(static fn (): Tag => throw TagRefused::unknownBeside($name, self::namesLike($name, $viewer)));

        $use = $this->uses->useOf([$tag->id], $viewer)[$tag->id] ?? new TagUse($tag->id, []);
        $groups = [];

        foreach ($this->typesFor($type) as $taggable) {
            if ($use->countOf($taggable) <= 0) {
                continue;
            }

            $hits = $this->content->hitsOf($tag->id, $taggable, $viewer, self::SHOWN_LIMIT, $page);

            $groups[] = [
                'type' => $taggable->type,
                'total' => $use->countOf($taggable),
                'records' => array_map(self::itemOf(...), $hits),
            ];
        }

        return [
            'tag' => $tag->name,
            'total' => $use->total(),
            'page' => $page,
            'types' => $groups,
        ];
    }

    /**
     * The sorts to read: the one with the type, or every sort when none is given.
     *
     * @param  Option<string>  $type
     * @return list<TaggableType>
     */
    private function typesFor(Option $type = new None()): array
    {
        $types = $this->types->all();

        foreach ($type as $named) {
            return [$this->types->find($named)->getOrThrow(TagRefused::takesNone($types))];
        }

        return $types;
    }

    /**
     * The names of the tags the viewer finds that hold the word, or are another form of it.
     *
     * @param  string  $name
     * @param  Actor  $viewer
     * @return list<string>
     */
    private static function namesLike(string $name, Actor $viewer): array
    {
        return Tag::query()->mostUsedFirst($viewer)->alike($name)->limit(self::ALIKE_LIMIT)->textsOf('name');
    }

    /**
     * A record as an agent reads it: its reference, its title and its state.
     *
     * @param  SearchHit  $hit
     * @return array<string, string>
     */
    private static function itemOf(SearchHit $hit): array
    {
        return [
            'record' => $hit->record->toText(),
            'title' => $hit->title,
            ...$hit->line->map(static fn (string $line): array => ['line' => $line])->getOrElse([]),
        ];
    }
}
