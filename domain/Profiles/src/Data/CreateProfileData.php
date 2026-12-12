<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new profile is made with.
 */
final class CreateProfileData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(32)]
        public readonly string $program,
        #[Max(64)]
        public readonly string $model,
        public readonly string $brief,
        public readonly bool $isMainAgent = false,
    ) {}
}
