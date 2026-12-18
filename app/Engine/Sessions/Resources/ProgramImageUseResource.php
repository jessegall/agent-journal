<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\ProgramImage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A hold on a built image, as the server reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProgramImageUseResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $programImageId
     * @param  string  $reservationKey
     * @param  CarbonImmutable  $expiresAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ProgramImageResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $programImageId,
        public readonly string $reservationKey,
        public readonly CarbonImmutable $expiresAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ProgramImage::class)]
        public readonly Option $root,
    ) {}
}
