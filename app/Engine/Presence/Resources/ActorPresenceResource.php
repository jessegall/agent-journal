<?php

declare(strict_types=1);

namespace App\Engine\Presence\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Whether an actor counts as online, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ActorPresenceResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  CarbonImmutable  $lastSignAt
     * @param  bool  $isOnline
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly CarbonImmutable $lastSignAt,
        public readonly bool $isOnline,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
