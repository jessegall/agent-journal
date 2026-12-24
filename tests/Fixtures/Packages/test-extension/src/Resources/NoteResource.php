<?php

declare(strict_types=1);

namespace Domain\TestExtension\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A note as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class NoteResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $title,
    ) {}
}
