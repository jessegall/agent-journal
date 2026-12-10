<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Stored\Data;

use App\Deprecated\Search\Data\EmittedHit;
use App\Deprecated\Search\Dtos\BufferedHit;
use App\Deprecated\Search\Dtos\HitIdentity;
use App\Deprecated\Search\Enums\ScoreTier;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One held search hit as a search's stored state writes it: its source, record, location and score.
 *
 * @deprecated
 */
final class StoredSearchHit extends Data
{
    public function __construct(
        public readonly string $source,
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
        public readonly string|null $location,
        public readonly int $score,
    ) {}

    public static function fromEmittedHit(EmittedHit $hit): self
    {
        return self::fromBufferedHit(new BufferedHit($hit->identity(), $hit->score));
    }

    public static function fromBufferedHit(BufferedHit $hit): self
    {
        return self::from([
            'source' => $hit->identity->sourceKey,
            'type' => $hit->identity->recordType,
            'id' => $hit->identity->recordId,
            'location' => $hit->identity->locationId,
            'score' => $hit->score->value,
        ]);
    }

    public function toBufferedHit(): BufferedHit
    {
        $identity = new HitIdentity($this->source, $this->type, $this->id, $this->location);
        $score = ScoreTier::from($this->score);

        return new BufferedHit(
            $identity,
            $score,
        );
    }
}
