<?php

declare(strict_types=1);

namespace App\Search\Dtos;

use App\Search\Data\RecordLocation;
use App\Search\Enums\ScoreTier;
use App\Search\Exceptions\SearchValueInvalid;
use App\Support\Data\RecordIdentity;
use Spatie\LaravelData\Dto;

/**
 * One match a source returns: a short plain title, the matching text around the words, the record it belongs to,
 * the tier it reached and, for an excerpt, where inside the record it lies.
 */
final class SearchResult extends Dto
{
    public const int TITLE_CHARACTER_LIMIT = 160;

    public const int EXCERPT_CHARACTER_LIMIT = 240;

    /**
     * @throws SearchValueInvalid
     */
    public function __construct(
        public readonly string $title,
        public readonly string $excerpt,
        public readonly RecordIdentity $reference,
        public readonly ScoreTier $score,
        public readonly RecordLocation|null $location = null,
    ) {
        if (trim($title) === '') {
            throw SearchValueInvalid::blank('title');
        }

        if (mb_strlen($title) > self::TITLE_CHARACTER_LIMIT) {
            throw SearchValueInvalid::tooLong('title', self::TITLE_CHARACTER_LIMIT);
        }

        if (mb_strlen($excerpt) > self::EXCERPT_CHARACTER_LIMIT) {
            throw SearchValueInvalid::tooLong('snippet', self::EXCERPT_CHARACTER_LIMIT);
        }
    }

    /**
     * A result whose title and excerpt are cut to their limits at whole Unicode characters, ending in … when cut.
     */
    public static function shortened(
        string $title,
        string $excerpt,
        RecordIdentity $reference,
        ScoreTier $score,
        RecordLocation|null $location = null,
    ): self {
        $cut = self::cut($title, self::TITLE_CHARACTER_LIMIT);
        $shortExcerpt = self::cut($excerpt, self::EXCERPT_CHARACTER_LIMIT);

        return new self(
            $cut,
            $shortExcerpt,
            $reference,
            $score,
            $location,
        );
    }

    /**
     * The identity this result has inside the source with the given qualified key.
     */
    public function identity(string $sourceKey): HitIdentity
    {
        return new HitIdentity($sourceKey, $this->reference->type, $this->reference->id, $this->location?->id);
    }

    /**
     * Below zero when this result comes first among one source's results: score descending, then identity.
     */
    public function compare(self $other): int
    {
        $order = $this->score->compare($other->score);

        if ($order !== 0) {
            return $order;
        }

        return $this->identity('')->compare($other->identity(''));
    }

    /**
     * The bytes this result's texts and identity take as a search carries them.
     */
    public function byteSize(): int
    {
        return strlen($this->title) + strlen($this->excerpt) + strlen($this->reference->id)
            + strlen((string) $this->location?->id) + strlen((string) $this->location?->label);
    }

    private static function cut(string $text, int $limit): string
    {
        $plain = (string) preg_replace('/[\p{C}\s]+/u', ' ', trim($text));

        if (mb_strlen($plain) <= $limit) {
            return $plain;
        }

        return mb_substr($plain, 0, $limit - 1).'…';
    }
}
