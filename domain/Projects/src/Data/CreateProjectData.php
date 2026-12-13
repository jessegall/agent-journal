<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new project is made with.
 */
final class CreateProjectData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
        #[Present, Max(400)]
        public readonly string $folder,
    ) {}
}
