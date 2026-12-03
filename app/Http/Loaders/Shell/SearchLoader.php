<?php

declare(strict_types=1);

namespace App\Http\Loaders\Shell;

use App\Actors\Contracts\CurrentActor;
use App\Http\Palette\PaletteHitData;
use App\Http\Palette\PaletteSearchData;
use App\Http\Palette\SearchInput;
use App\Mcp\Support\DeclaredSearch;
use App\Records\Contracts\RecordRepository;
use App\Search\Contracts\RecordSearch;
use App\Search\Contracts\SearchSources;
use App\Search\Data\EmittedHit;
use App\Search\Dtos\DeclaredSearchable;
use App\Search\Dtos\SearchAnswer;
use App\Search\Dtos\SearchOwner;
use App\Search\Dtos\SearchReader;
use App\Search\Dtos\SearchRequest;
use App\Search\Dtos\SearchWords;
use App\Search\Enums\SearchSurface;
use App\Search\Exceptions\SearchWordsInvalid;
use App\Search\SearchOwnerService;
use Illuminate\Contracts\Session\Session;

/**
 * The keyboard palette's search: one call of the common search service for the viewer, bound to the palette, with
 * each hit's page; words too short to search give the hints of the eligible sources. The agent tool answers the same
 * words with the same hits in the same order for the same access.
 */
final readonly class SearchLoader
{
    private const string TOO_SHORT = 'too_short';

    public function __construct(
        private RecordSearch $coordinator,
        private SearchSources $eligibility,
        private RecordRepository $records,
        private CurrentActor $actors,
        private SearchOwnerService $owners,
        private Session $session,
    ) {}

    public function __invoke(SearchInput $input): PaletteSearchData
    {
        if ($input->continuation === null && mb_strlen(trim($input->query)) < SearchWords::CHARACTER_MINIMUM) {
            return $this->tooShort($input->query);
        }

        $owner = $this->owner();
        $reader = $this->reader();

        $request = SearchRequest::parse(
            query: $input->continuation === null ? $input->query : null,
            within: $input->continuation === null ? $input->within : null,
            limit: $input->limit,
            continuation: $input->continuation,
        );

        $answer = $this->coordinator->search($owner, $reader, $request);

        return $this->dataOf($answer);
    }

    /**
     * Input too short to search: the hints of the eligible sources, such as Type task 7, and no record query.
     */
    private function tooShort(string $query): PaletteSearchData
    {
        return PaletteSearchData::from([
            'status' => self::TOO_SHORT,
            'hits' => [],
            'directOpenLabel' => null,
            'hints' => $this->eligibility->hints($this->reader(), $query),
            'alternatives' => [],
            'narrowerScopes' => [],
            'reason' => SearchWordsInvalid::tooShort(SearchWords::CHARACTER_MINIMUM)->getMessage(),
            'continuation' => null,
        ]);
    }

    private function dataOf(SearchAnswer $answer): PaletteSearchData
    {
        $shown = $answer->directOpen === null ? $answer->hits : [
            $answer->directOpen,
            ...$answer->hits,
        ];

        $pages = $this->pagesOf($shown);
        $firstHitPage = $answer->directOpen === null ? 0 : 1;
        $hits = [];

        foreach ($answer->hits as $index => $hit) {
            $hits[] = PaletteHitData::of($hit, $pages[$index + $firstHitPage] ?? null);
        }

        $fields = [
            'status' => $answer->status->value,
            'hits' => $hits,
            'directOpenLabel' => $answer->directOpen === null ? null : "Open {$answer->directOpen->excerpt}",
            'hints' => [],
            'alternatives' => $answer->scope === null ? [] : $answer->scope->sources,
            'narrowerScopes' => $answer->narrowerScopes,
            'reason' => $answer->reason,
            'continuation' => $answer->continuation,
        ];

        if ($answer->directOpen !== null) {
            $fields['directOpen'] = PaletteHitData::of($answer->directOpen, $pages[0] ?? null);
        }

        return PaletteSearchData::from($fields);
    }

    /**
     * The page of each shown hit, by its position: the record's page with the query that opens it at the hit's
     * location, read for all the hits' records in one batch; none for a record without a page.
     *
     * @param  list<EmittedHit>  $hits
     * @return array<int, string|null>
     */
    private function pagesOf(array $hits): array
    {
        $records = array_map(fn (EmittedHit $hit) => $hit->reference, $hits);
        $routes = [];

        foreach ($this->records->visibleCards($records) as $card) {
            $routes["{$card->type}\0{$card->id}"] = $card->route;
        }

        $pages = [];

        foreach ($hits as $index => $hit) {
            $route = $routes["{$hit->reference->type}\0{$hit->reference->id}"] ?? null;
            $query = $this->eligibility->access($this->sourceOf($hit))->pageQuery($hit->location);
            $pages[$index] = $this->routeWithQuery($route, $query);
        }

        return $pages;
    }

    private function sourceOf(EmittedHit $hit): DeclaredSearchable
    {
        return $this->eligibility->source($this->reader(), $hit->sourceKey);
    }

    private function owner(): SearchOwner
    {
        return $this->owners->of(
            $this->session->getId(),
            $this->actors->actor(),
            DeclaredSearch::TOOL,
            SearchSurface::Palette,
        );
    }

    private function reader(): SearchReader
    {
        return new SearchReader($this->actors->actor(), SearchSurface::Palette);
    }

    /**
     * @param  array<string, string>  $query
     */
    private function routeWithQuery(string|null $route, array $query): string|null
    {
        if ($route === null || $query === []) {
            return $route;
        }

        return $route.'?'.http_build_query($query);
    }
}
