<?php

declare(strict_types=1);

namespace Domain\TestExtension\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Who switched on that programs may be added, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProgramAllowanceResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
    ) {}
}
