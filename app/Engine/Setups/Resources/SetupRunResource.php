<?php

declare(strict_types=1);

namespace App\Engine\Setups\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Setups\Enums\SetupRunStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * How far an actor came through one setup, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SetupRunResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $setup
     * @param  SetupRunStatus  $status
     * @param  int  $stage
     * @param  CarbonImmutable  $statusChangedAt
     * @param  Option<string>  $completedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $setup,
        public readonly SetupRunStatus $status,
        public readonly int $stage,
        public readonly CarbonImmutable $statusChangedAt,
        public readonly Option $completedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
