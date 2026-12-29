<?php

declare(strict_types=1);

namespace Domain\TestExtension\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A note as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class NoteResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $title,
        public readonly Carbon $createdAt,
    ) {}
}
