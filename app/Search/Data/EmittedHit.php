<?php

declare(strict_types=1);

namespace App\Search\Data;

use App\Search\Dtos\DeclaredSearchable;
use App\Search\Dtos\HitIdentity;
use App\Search\Dtos\SearchResult;
use App\Search\Enums\ScoreTier;
use App\Support\Data\RecordIdentity;
use Spatie\LaravelData\Data;

/**
 * One hit as the search shows it: the source's key and label, the title and excerpt, the record, the tier and the
 * read that opens it, checked for this reader when it was emitted.
 */
final class EmittedHit extends Data
{
    public function __construct(
        public readonly string $sourceKey,
        public readonly string $sourceLabel,
        public readonly string $title,
        public readonly string $excerpt,
        public readonly RecordIdentity $reference,
        public readonly ScoreTier $score,
        public readonly RecordLocation|null $location,
        public readonly OpenAction $open,
    ) {}

    public static function of(DeclaredSearchable $source, SearchResult $result, OpenAction $open): self
    {
        return new self(
            $source->qualifiedKey,
            $source->label(),
            $result->title,
            $result->excerpt,
            $result->reference,
            $result->score,
            $result->location,
            $open,
        );
    }

    /**
     * The same hit with its optional excerpt left out, for an answer whose bytes are nearly full.
     */
    public function withoutExcerpt(): self
    {
        return clone ($this, ['excerpt' => '']);
    }

    /**
     * The bytes the hit takes in an answer.
     */
    public function byteSize(): int
    {
        return strlen(json_encode($this->toArray(), JSON_THROW_ON_ERROR));
    }

    public function identity(): HitIdentity
    {
        return new HitIdentity($this->sourceKey, $this->reference->type, $this->reference->id, $this->location?->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'searchable' => $this->sourceKey,
            'label' => $this->sourceLabel,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'reference' => [
                'type' => $this->reference->type,
                'id' => $this->reference->id,
            ],
            'location' => $this->location === null ? null : [
                'id' => $this->location->id,
                'label' => $this->location->label,
            ],
            'score' => $this->score->value,
            'open' => $this->open->toArray(),
        ];
    }
}
