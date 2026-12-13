<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The name an actor goes by.
 */
final class UpdateActorData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
    ) {}
}
