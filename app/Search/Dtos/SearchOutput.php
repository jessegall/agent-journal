<?php

declare(strict_types=1);

namespace App\Search\Dtos;

use App\Search\Data\EmittedHit;
use App\Search\Enums\ScopeOutput;
use App\Search\Enums\SearchStatus;
use Spatie\LaravelData\Dto;

/**
 * What one search call answers: its status, the hits in one order, a direct open for a complete reference, the sources
 * when several recognize it, the next continuation, the narrower scopes that avoid a stalled source, and the scope
 * alternatives when the scope could not be used.
 */
final class SearchOutput extends Dto
{
    /**
     * @param  list<EmittedHit>  $hits
     * @param  list<string>  $sourceChoices  qualified keys of the sources that recognized the reference
     * @param  list<string>  $narrowerScopes  qualified keys a fresh scoped search may use instead
     * @param  list<string>  $failedSources  qualified keys of the sources whose batch the search could not use
     */
    public function __construct(
        public readonly SearchStatus $status,
        public readonly array $hits = [],
        public readonly EmittedHit|null $directOpen = null,
        public readonly array $sourceChoices = [],
        public readonly string|null $continuation = null,
        public readonly array $narrowerScopes = [],
        public readonly ScopeResolution|null $scope = null,
        public readonly string|null $words = null,
        public readonly string|null $reason = null,
        public readonly array $failedSources = [],
    ) {}

    public static function noSources(): self
    {
        return new self(SearchStatus::NoSources);
    }

    public static function restart(): self
    {
        return new self(SearchStatus::Restart);
    }

    /**
     * Not even one hit with its open action fits an answer: a terminal outcome, with no continuation to repeat.
     */
    public static function resultTooLarge(): self
    {
        return new self(
            SearchStatus::ResultTooLarge,
            reason: 'A matching hit is too large to show; search with words that name it more closely.',
        );
    }

    public static function forScope(ScopeResolution $scope): self
    {
        $status = $scope->output === ScopeOutput::Ambiguous ? SearchStatus::AmbiguousScope : SearchStatus::UnknownScope;

        return new self($status, scope: $scope);
    }

    /**
     * The fresh scoped searches an incomplete answer offers: the same words within each narrower scope.
     *
     * @return list<array{query: string, within: string}>
     */
    public function narrowerSearches(): array
    {
        if ($this->words === null) {
            return [];
        }

        return array_map(fn (string $key) => [
            'query' => $this->words,
            'within' => $key,
        ], $this->narrowerScopes);
    }

    /**
     * @param  list<string>  $sources
     */
    public function withFailedSources(array $sources): self
    {
        return clone ($this, ['failedSources' => $sources]);
    }

    public function withContinuation(string|null $continuation = null): self
    {
        return clone ($this, ['continuation' => $continuation]);
    }
}
