<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Search\Enums\SearchRequestType;
use App\Deprecated\Search\Exceptions\SearchRequestInvalid;
use App\Deprecated\Search\Exceptions\SearchWordsInvalid;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SearchText;

/**
 * One search the caller asked for, checked before any source runs: fresh words with an optional scope, a
 * continuation of an earlier search, or a discovery page of the sources it may search. Every refusal happens here,
 * so a refused request reads nothing.
 *
 * @deprecated
 */
final class SearchRequest extends Dto
{
    public const int DEFAULT_LIMIT = 10;

    public const int LIMIT_MAXIMUM = 50;

    private function __construct(
        public readonly SearchRequestType $type,
        public readonly SearchText|null $words,
        public readonly string|null $within,
        public readonly int $limit,
        public readonly string|null $continuation = null,
        public readonly string|null $prefix = null,
    ) {}

    /**
     * @throws SearchRequestInvalid
     * @throws SearchWordsInvalid
     */
    public static function parse(
        string|null $query = null,
        string|null $within = null,
        int|null $limit = null,
        string|null $continuation = null,
        bool $shouldDiscover = false,
        string|null $prefix = null,
    ): self {
        $checkedLimit = self::checkedLimit($limit);

        if ($continuation !== null) {
            return self::continuing($continuation, $query, $within, $shouldDiscover, $checkedLimit);
        }

        if ($shouldDiscover) {
            return self::discovery($query, $within, $prefix, $checkedLimit);
        }

        return self::fresh($query, $within, $checkedLimit);
    }

    public function isDiscovery(): bool
    {
        return $this->type === SearchRequestType::Discovery;
    }

    public function continues(): bool
    {
        return $this->type === SearchRequestType::Continuation;
    }

    /**
     * The prefix a discovery request lists the sources by.
     *
     * @throws SearchRequestInvalid
     */
    public function discoveryPrefix(): string
    {
        if ($this->prefix === null) {
            throw SearchRequestInvalid::withoutWords();
        }

        return $this->prefix;
    }

    /**
     * The handle a continuation request carries.
     *
     * @throws SearchRequestInvalid
     */
    public function continuationHandle(): string
    {
        if ($this->continuation === null) {
            throw SearchRequestInvalid::withoutWords();
        }

        return $this->continuation;
    }

    /**
     * @throws SearchRequestInvalid
     */
    private static function continuing(
        string $continuation,
        string|null $query,
        string|null $within,
        bool $shouldDiscover,
        int $limit,
    ): self {
        if ($query !== null) {
            throw SearchRequestInvalid::conflicting('continuation', 'query');
        }

        if ($within !== null) {
            throw SearchRequestInvalid::conflicting('continuation', 'within');
        }

        if ($shouldDiscover) {
            throw SearchRequestInvalid::conflicting('continuation', 'discover');
        }

        return new self(SearchRequestType::Continuation, null, null, $limit, $continuation);
    }

    /**
     * @throws SearchRequestInvalid
     */
    private static function checkedLimit(int|null $limit = null): int
    {
        if ($limit === null) {
            return self::DEFAULT_LIMIT;
        }

        if (self::hasInvalidLimit($limit)) {
            throw SearchRequestInvalid::limitOutOfRange(1, self::LIMIT_MAXIMUM);
        }

        return $limit;
    }

    private static function scope(string|null $within = null): string|null
    {
        if ($within === null) {
            return null;
        }

        return trim($within);
    }

    private static function trimmedPrefix(string|null $prefix = null): string
    {
        if ($prefix === null) {
            return '';
        }

        return trim($prefix);
    }

    private static function discovery(
        string|null $query,
        string|null $within,
        string|null $prefix,
        int $checkedLimit,
    ): self {
        if ($query !== null) {
            throw SearchRequestInvalid::conflicting('discover', 'query');
        }

        if ($within !== null) {
            throw SearchRequestInvalid::conflicting('discover', 'within');
        }

        $discoveryPrefix = self::trimmedPrefix($prefix);

        return new self(SearchRequestType::Discovery, null, null, $checkedLimit, null, $discoveryPrefix);
    }

    private static function fresh(string|null $query, string|null $within, int $checkedLimit): self
    {
        if ($query === null) {
            throw SearchRequestInvalid::withoutWords();
        }

        if (self::hasBlankScope($within)) {
            throw SearchRequestInvalid::blankScope();
        }

        $scope = self::scope($within);

        return new self(SearchRequestType::Fresh, SearchText::fromInput($query), $scope, $checkedLimit);
    }

    private static function hasInvalidLimit(int $limit): bool
    {
        return $limit < 1 || $limit > self::LIMIT_MAXIMUM;
    }

    /** @phpstan-assert-if-true !=null $within */
    private static function hasBlankScope(string|null $within = null): bool
    {
        return $within !== null && trim($within) === '';
    }
}
