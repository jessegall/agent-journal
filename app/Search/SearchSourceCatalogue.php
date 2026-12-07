<?php

declare(strict_types=1);

namespace App\Search;

use App\Access\Contracts\ReadGrant;
use App\Domains\Contracts\DomainAvailability;
use App\Search\Contracts\SearchAccess;
use App\Search\Contracts\SearchSourceCatalogue as SearchSourceCatalogueContract;
use App\Search\Dtos\DeclaredSearchable;
use App\Search\Dtos\DiscoveryPage;
use App\Search\Dtos\ScopeResolution;
use App\Search\Dtos\SearchReader;
use App\Search\Dtos\SearchRequest;
use App\Search\Exceptions\SearchableMissing;
use App\Search\Exceptions\SearchValueInvalid;
use Illuminate\Contracts\Container\Container;

/**
 * Which published sources one reader may search now: its owner and every domain the owner requires are available,
 * and its access policy lets the reader in. Discovery, scope resolution, dispatch, resume and open all ask here,
 * so a source the reader may not search reads exactly as one that does not exist.
 */
final readonly class SearchSourceCatalogue implements SearchSourceCatalogueContract
{
    public function __construct(
        private SearchSourceRegistry $search,
        private DomainAvailability $availability,
        private ReadGrant $reads,
        private Container $container,
    ) {}

    /**
     * Every source the reader may search, in binary key order.
     *
     * @return list<DeclaredSearchable>
     */
    public function eligible(SearchReader $reader): array
    {
        $admitted = array_filter(
            $this->search->all(),
            fn (DeclaredSearchable $source) => $this->admits($reader, $source),
        );

        return array_values($admitted);
    }

    public function admits(SearchReader $reader, DeclaredSearchable $source): bool
    {
        if (! $this->availability->isEnabled($source->owner)) {
            return false;
        }

        if (! $reader->surface->needsReadGrant()) {
            return true;
        }

        $access = $this->access($source);

        return $this->reads->allows($access->agentRead());
    }

    /**
     * The eligible source with this qualified key; an ineligible one is missing just as an absent one is.
     *
     * @throws SearchableMissing
     */
    public function source(SearchReader $reader, string $qualifiedKey): DeclaredSearchable
    {
        if (! $this->search->has($qualifiedKey)) {
            throw SearchableMissing::forKey($qualifiedKey);
        }

        $source = $this->search->get($qualifiedKey);

        if (! $this->admits($reader, $source)) {
            throw SearchableMissing::forKey($qualifiedKey);
        }

        return $source;
    }

    /**
     * The access policy of one source, built by the container when a search reaches it.
     */
    public function access(DeclaredSearchable $source): SearchAccess
    {
        return $this->container->make($source->searchable->accessClass);
    }

    /**
     * The scope a request names: every source when it names none, else what its within resolves to; resolving reads
     * declarations only, so an unknown or ambiguous scope runs no provider.
     */
    public function scopeOf(SearchReader $reader, SearchRequest $request): ScopeResolution
    {
        if ($request->within === null) {
            return ScopeResolution::everywhere();
        }

        return $this->resolve($reader, $request->within);
    }

    /**
     * Resolves what the caller typed as a scope: an exact key first, else the whole trimmed label in folded form.
     */
    public function resolve(SearchReader $reader, string $selected): ScopeResolution
    {
        $eligible = $this->eligible($reader);

        foreach ($eligible as $source) {
            if ($this->isSelectedSource($source, $selected)) {
                return ScopeResolution::resolved($source);
            }
        }

        $withLabel = array_filter($eligible, fn (DeclaredSearchable $source) => $source->hasLabel($selected));
        $labelled = array_values($withLabel);

        if ($this->hasSingleLabelledSource($labelled)) {
            return ScopeResolution::resolved($labelled[0]);
        }

        if ($this->hasLabelledSources($labelled)) {
            return ScopeResolution::ambiguous($labelled);
        }

        return ScopeResolution::unknown($eligible);
    }

    /**
     * The inline hints the eligible sources give for an input too short to search, such as Type task 7 for 7; it
     * reads declarations only, so no record query runs until the input qualifies.
     *
     * @return list<string>
     */
    public function hints(SearchReader $reader, string $input): array
    {
        $hints = [];

        foreach ($this->eligible($reader) as $source) {
            $recognizer = $source->recognizer($this->container);
            $hint = $recognizer?->hint($input);

            if ($hint !== null) {
                $hints[] = $hint;
            }
        }

        return $hints;
    }

    /**
     * One page of the eligible sources whose key or label starts with the prefix, after the given key.
     *
     * @throws SearchValueInvalid
     */
    public function discover(
        SearchReader $reader,
        string $prefix,
        int $size = DiscoveryPage::DEFAULT_SIZE,
        string|null $after = null,
    ): DiscoveryPage {
        if ($this->hasInvalidPageSize($size)) {
            throw SearchValueInvalid::outOfRange('discovery page size', DiscoveryPage::SIZE_LIMIT);
        }

        $sources = $this->eligible($reader);

        $eligible = array_filter(
            $sources,
            fn (DeclaredSearchable $source) => ($after === null || strcmp($source->qualifiedKey, $after) > 0)
                && $source->startsWith($prefix),
        );

        $matching = array_values($eligible);

        $page = array_slice($matching, 0, $size);
        $nextAfter = count($matching) > $size ? $page[$size - 1]->qualifiedKey : null;

        return new DiscoveryPage($prefix, $page, $nextAfter);
    }

    /** @phpstan-assert-if-true !array{} $labelled */
    private function hasLabelledSources(mixed $labelled): bool
    {
        return $labelled !== [];
    }

    /** @param  array<array-key, mixed>  $labelled */
    private function hasSingleLabelledSource(array $labelled): bool
    {
        return count($labelled) === 1;
    }

    private function isSelectedSource(\App\Search\Dtos\DeclaredSearchable $source, string $selected): bool
    {
        return $source->qualifiedKey === $selected;
    }

    private function hasInvalidPageSize(int $size): bool
    {
        return $size < 1 || $size > DiscoveryPage::SIZE_LIMIT;
    }
}
