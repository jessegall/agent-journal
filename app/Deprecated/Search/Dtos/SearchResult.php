<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Search\Data\RecordLocation;
use App\Deprecated\Search\Enums\ScoreTier;
use App\Deprecated\Support\Data\RecordIdentity;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\HitIdentity;

/**
 * One match a source returns: a short plain title, the matching text around the words, the record it belongs to,
 * the tier it reached and, for an excerpt, where inside the record it lies.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class SearchResult extends Dto
{
    public const int TITLE_CHARACTER_LIMIT = 160;

    public const int EXCERPT_CHARACTER_LIMIT = 240;

    public function __construct(
        #[Max(self::TITLE_CHARACTER_LIMIT)]
        public readonly string $title,
        #[Present, Max(self::EXCERPT_CHARACTER_LIMIT)]
        public readonly string $excerpt,
        public readonly RecordIdentity $reference,
        public readonly ScoreTier $score,
        public readonly RecordLocation|null $location = null,
    ) {}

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

        return self::validateAndCreate([
            'title' => $cut,
            'excerpt' => $shortExcerpt,
            'reference' => $reference,
            'score' => $score,
            'location' => $location,
        ]);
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

        if ($this->hasDifferentOrder($order)) {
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

    public function withoutExcerpt(): self
    {
        return clone ($this, ['excerpt' => '']);
    }

    private static function cut(string $text, int $limit): string
    {
        $plain = (string) preg_replace('/[\p{C}\s]+/u', ' ', trim($text));

        if (self::fitsLengthLimit($plain, $limit)) {
            return $plain;
        }

        return mb_substr($plain, 0, $limit - 1).'…';
    }

    private static function fitsLengthLimit(string $plain, int $limit): bool
    {
        return mb_strlen($plain) <= $limit;
    }

    private function hasDifferentOrder(int $order): bool
    {
        return $order !== 0;
    }
}
