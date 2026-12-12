<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An actor as it is sent out: its id.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ActorResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
    ) {}
}
