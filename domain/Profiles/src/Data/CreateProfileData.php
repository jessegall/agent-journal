<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What a new profile is made with.
 */
final class CreateProfileData extends JournalData
{
    /**
     * @param  list<ProfileRequirementData>|Optional  $requirements
     */
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(32)]
        public readonly string $program,
        #[Max(64)]
        public readonly string $model,
        public readonly string $brief,
        #[Max(32)]
        public readonly string|Optional $effort = new Optional(),
        public readonly bool $isMainAgent = false,
        public readonly ProfileAccessData|Optional $access = new Optional(),
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array|Optional $requirements = new Optional(),
    ) {}
}
