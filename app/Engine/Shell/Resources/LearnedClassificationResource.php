<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The actions an agent gave for a segment shape, as they are sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class LearnedClassificationResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $shape,
        public readonly string $program,
        public readonly string $actions,
    ) {}
}
