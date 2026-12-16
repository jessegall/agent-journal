<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A hold on a built image, as the server reads it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProgramImageUseResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $programImageId,
        public readonly string $reservationKey,
    ) {}
}
