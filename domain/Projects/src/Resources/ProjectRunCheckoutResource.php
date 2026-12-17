<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The checkout a run mounted, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectRunCheckoutResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $driverRunId,
        public readonly string $checkoutId,
    ) {}
}
