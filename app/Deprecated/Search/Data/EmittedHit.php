<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Data;

use App\Deprecated\Search\Dtos\DeclaredSearchable;
use App\Deprecated\Search\Dtos\HitIdentity;
use App\Deprecated\Search\Dtos\SearchResult;
use App\Deprecated\Search\Enums\ScoreTier;
use App\Deprecated\Support\Data\RecordIdentity;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use App\Deprecated\Search\Data\RecordLocation;
use App\Deprecated\Search\Data\OpenAction;

/**
 * One hit as the search shows it: the source's key and label, the title and excerpt, the record, the tier and the
 * read that opens it, checked for this reader when it was emitted.
 *
 * @deprecated
 */
final class EmittedHit extends Data
{
    #[Computed]
    public string $title {
        get => $this->match->title;
    }

    #[Computed]
    public string $excerpt {
        get => $this->match->excerpt;
    }

    #[Computed]
    public RecordIdentity $reference {
        get => $this->match->reference;
    }

    #[Computed]
    public ScoreTier $score {
        get => $this->match->score;
    }

    #[Computed]
    public RecordLocation|null $location {
        get => $this->match->location;
    }

    public function __construct(
        public readonly string $sourceKey,
        public readonly string $sourceLabel,
        #[Hidden]
        public readonly SearchResult $match,
        public readonly OpenAction $open,
    ) {}

    public static function of(DeclaredSearchable $source, SearchResult $result, OpenAction $open): self
    {
        return new self(
            $source->qualifiedKey,
            $source->label(),
            $result,
            $open,
        );
    }

    /**
     * The same hit with its optional excerpt left out, for an answer whose bytes are nearly full.
     */
    public function withoutExcerpt(): self
    {
        return clone ($this, ['match' => $this->match->withoutExcerpt()]);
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
