<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Search\Data\EmittedHit;
use App\Deprecated\Search\Enums\ScopeOutput;
use App\Deprecated\Search\Enums\SearchStatus;
use App\Deprecated\Search\SearchProgress;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\ScopeResolution;

/**
 * What one search call answers: its status, the hits in one order, a direct open for a complete reference, the sources
 * when several recognize it, the next continuation, the narrower scopes that avoid a stalled source, and the scope
 * alternatives when the scope could not be used.
 *
 * @deprecated
 */
final class SearchOutput extends Dto
{
    private const string SOURCE_STALLED = 'A source did not answer in time; search one of the other sources instead.';

    private const string LIMIT_REACHED = 'The search reached its work limit before it found more; search again with other words.';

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

    /**
     * Ends this attempt with no cursor, offering each other source as a fresh scope only when narrowing avoids the
     * source that stalled.
     *
     * @param  array<string, DeclaredSearchable>  $sources
     * @param  list<EmittedHit>  $emitted
     */
    public static function incomplete(
        SearchProgress $progress,
        array $sources,
        array $emitted,
        string|null $stalledKey = null,
    ): self {
        $keys = array_keys($sources);

        $unfinished = array_filter(
            $keys,
            fn (string $key) => $key !== $stalledKey && ! $progress->sources[$key]->isDone(),
        );

        $others = array_values($unfinished);

        $narrower = count($sources) > 1 && $progress->within === null ? $others : [];

        return new self(
            SearchStatus::Incomplete,
            $emitted,
            narrowerScopes: $narrower,
            words: $narrower === [] ? null : $progress->words->text,
            reason: $narrower === [] ? self::LIMIT_REACHED : self::SOURCE_STALLED,
        );
    }
}
