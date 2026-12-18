<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The actions an agent gave for a segment shape, as they are sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class LearnedClassificationResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $shape
     * @param  string  $program
     * @param  string  $actions
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $shape,
        public readonly string $program,
        public readonly string $actions,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
