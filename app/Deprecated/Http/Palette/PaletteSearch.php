<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Palette;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Palette\Data\PaletteHitData;
use App\Deprecated\Http\Palette\Data\PaletteSearchData;
use App\Deprecated\Http\Palette\Data\SearchInput;
use App\Deprecated\Mcp\Support\DeclaredSearch;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Search\Contracts\RecordSearch;
use App\Deprecated\Search\Contracts\SearchSourceCatalogue as SearchSourceCatalogueContract;
use App\Deprecated\Search\Data\EmittedHit;
use App\Deprecated\Search\Dtos\DeclaredSearchable;
use App\Deprecated\Search\Dtos\SearchOutput;
use App\Deprecated\Search\Dtos\SearchOwner;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Search\Dtos\SearchRequest;
use App\Deprecated\Search\Dtos\SearchText;
use App\Deprecated\Search\Enums\SearchSurface;
use App\Deprecated\Search\Exceptions\SearchWordsInvalid;
use App\Deprecated\Search\SearchOwnerService;
use Illuminate\Contracts\Session\Session;

/**
 * The keyboard palette's search: one call of the common search service for the viewer, bound to the palette, with
 * each hit's page; words too short to search give the hints of the eligible sources. The agent tool answers the same
 * words with the same hits in the same order for the same access.
 *
 * @deprecated
 */
final readonly class PaletteSearch
{
    private const string TOO_SHORT = 'too_short';

    public function __construct(
        private RecordSearch $main,
        private SearchSourceCatalogueContract $eligibility,
        private RecordRegistry $records,
        private CurrentActor $actors,
        private SearchOwnerService $owners,
        private Session $session,
    ) {}

    public function __invoke(SearchInput $input): PaletteSearchData
    {
        $term = trim($input->query);

        if ($this->hasShortInitialSearch($input, $term)) {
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

        $output = $this->main->search($owner, $reader, $request);

        return $this->dataOf($output);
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
            'reason' => SearchWordsInvalid::tooShort(SearchText::CHARACTER_MINIMUM)->getMessage(),
            'continuation' => null,
        ]);
    }

    private function dataOf(SearchOutput $output): PaletteSearchData
    {
        $shown = $output->directOpen === null ? $output->hits : [
            $output->directOpen,
            ...$output->hits,
        ];

        $pages = $this->pagesOf($shown);
        $firstHitPage = $output->directOpen === null ? 0 : 1;
        $hits = [];

        foreach ($output->hits as $index => $hit) {
            $hits[] = PaletteHitData::of($hit, $pages[$index + $firstHitPage] ?? null);
        }

        $fields = [
            'status' => $output->status->value,
            'hits' => $hits,
            'directOpenLabel' => $output->directOpen === null ? null : "Open {$output->directOpen->excerpt}",
            'hints' => [],
            'alternatives' => $output->scope === null ? [] : $output->scope->sources,
            'narrowerScopes' => $output->narrowerScopes,
            'reason' => $output->reason,
            'continuation' => $output->continuation,
        ];

        if ($output->directOpen !== null) {
            $fields['directOpen'] = PaletteHitData::of($output->directOpen, $pages[0] ?? null);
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
            $path = $this->eligibility->access($this->sourceOf($hit))->pagePath($hit->location);
            $pages[$index] = $this->routeWithPath($route, $path);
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
     * The record's address with the path that opens it at the hit's place; the address alone for none.
     */
    private function routeWithPath(string|null $route, string $path): string|null
    {
        if ($route === null) {
            return null;
        }

        return $route.$path;
    }

    private function hasShortInitialSearch(SearchInput $input, string $term): bool
    {
        return $input->continuation === null && mb_strlen($term) < SearchText::CHARACTER_MINIMUM;
    }
}
