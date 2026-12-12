<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new project is made with.
 */
final class CreateProjectData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(400)]
        public readonly string $folder,
    ) {}
}
