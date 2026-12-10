<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Stored\Data;

use App\Deprecated\Search\Dtos\SourcePosition;
use App\Deprecated\Search\SourceProgress;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use App\Deprecated\Search\Stored\Data\StoredSearchHit;

/**
 * One source's progress as a search's stored state writes it: where it stopped and the hits it still holds.
 *
 * @deprecated
 */
final class StoredSourceProgress extends Data
{
    /**
     * @param  array<string, mixed>|null  $position
     * @param  list<StoredSearchHit>  $buffer
     */
    public function __construct(
        public readonly string $source,
        public readonly array|null $position,
        public readonly bool $isExhausted,
        #[DataCollectionOf(StoredSearchHit::class)]
        public readonly array $buffer,
        public readonly int $stalls,
        public readonly bool $hasFailed,
    ) {}

    public static function fromSourceProgress(SourceProgress $progress): self
    {
        return self::from([
            'source' => $progress->sourceKey,
            'position' => $progress->position?->fields,
            'isExhausted' => $progress->isExhausted,
            'buffer' => $progress->buffer,
            'stalls' => $progress->stalls,
            'hasFailed' => $progress->hasFailed,
        ]);
    }

    public function toSourceProgress(): SourceProgress
    {
        $position = $this->position();
        $buffer = array_map(fn (StoredSearchHit $hit) => $hit->toBufferedHit(), $this->buffer);

        return new SourceProgress(
            $this->source,
            $position,
            $this->isExhausted,
            $buffer,
            $this->stalls,
            $this->hasFailed,
        );
    }

    private function position(): SourcePosition|null
    {
        if ($this->position === null) {
            return null;
        }

        return SourcePosition::of($this->position);
    }
}
