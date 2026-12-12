<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A stored segment shape as it is sent out: the shape, its program and the actions it is labelled with.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ShapeEmbeddingResource extends Resource
{
    /**
     * @param  list<string>|null  $actions
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $shape,
        public readonly string $program,
        public readonly array|null $actions = null,
    ) {}
}
