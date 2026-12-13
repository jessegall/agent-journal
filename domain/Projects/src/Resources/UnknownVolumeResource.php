<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use Domain\Projects\Enums\VolumeFault;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A volume that needs a look.
 */
final class UnknownVolumeResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly VolumeFault $fault,
        public readonly string $madeAt,
    ) {}
}
