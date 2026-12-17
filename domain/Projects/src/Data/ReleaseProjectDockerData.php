<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The container that stopped, as Docker names it, whose folder Docker stores are released.
 */
final class ReleaseProjectDockerData extends JournalData
{
    public function __construct(
        #[Filled]
        public readonly string $container,
    ) {}
}
