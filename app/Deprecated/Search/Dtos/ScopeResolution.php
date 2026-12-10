<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Search\Enums\ScopeOutput;
use App\Deprecated\Search\Exceptions\SearchableMissing;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\DeclaredSearchable;
use App\Deprecated\Search\Dtos\SearchScope;

/**
 * What a key or label the caller chose resolved to among the sources it may search: the one source, or for an
 * ambiguous or unknown choice at most five eligible alternatives to choose from.
 *
 * @deprecated
 */
final class ScopeResolution extends Dto
{
    public const int ALTERNATIVE_LIMIT = 5;

    /**
     * The search arguments that page every source the caller may search, offered beside an unresolved answer.
     */
    public const array DISCOVERY_ACTION = [
        'discover' => true,
        'prefix' => '',
    ];

    /**
     * @param  list<DeclaredSearchable>  $sources
     */
    private function __construct(
        public readonly ScopeOutput $output,
        public readonly array $sources,
    ) {}

    public static function everywhere(): self
    {
        return new self(ScopeOutput::Everywhere, []);
    }

    public static function resolved(DeclaredSearchable $source): self
    {
        return new self(ScopeOutput::Resolved, [$source]);
    }

    /**
     * @param  list<DeclaredSearchable>  $choices
     */
    public static function ambiguous(array $choices): self
    {
        return new self(ScopeOutput::Ambiguous, array_slice($choices, 0, self::ALTERNATIVE_LIMIT));
    }

    /**
     * @param  list<DeclaredSearchable>  $alternatives
     */
    public static function unknown(array $alternatives): self
    {
        return new self(ScopeOutput::Unknown, array_slice($alternatives, 0, self::ALTERNATIVE_LIMIT));
    }

    public function isResolved(): bool
    {
        return $this->output === ScopeOutput::Resolved;
    }

    /**
     * The scope a search runs over on this answer.
     *
     * @throws SearchableMissing
     */
    public function searchScope(): SearchScope
    {
        if ($this->output === ScopeOutput::Everywhere) {
            return SearchScope::everywhere();
        }

        return SearchScope::within($this->source()->qualifiedKey);
    }

    /**
     * The one source a resolved scope names.
     *
     * @throws SearchableMissing
     */
    public function source(): DeclaredSearchable
    {
        if (! $this->isResolved()) {
            throw SearchableMissing::forKey('');
        }

        return $this->sources[0];
    }

    /**
     * The qualified keys of the alternatives, for the caller to choose from.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(fn (DeclaredSearchable $source) => $source->qualifiedKey, $this->sources);
    }
}
