<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a profile; a field left out is not changed.
 */
final class UpdateProfileData extends JournalData
{
    /**
     * @param  list<ProfileRequirementData>|Optional  $requirements
     */
    public function __construct(
        #[Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(32)]
        public readonly string|Optional $program = new Optional(),
        #[Max(64)]
        public readonly string|Optional $model = new Optional(),
        #[Max(32)]
        public readonly string|Optional $effort = new Optional(),
        public readonly string|Optional $brief = new Optional(),
        public readonly ProfileAccessData|Optional $access = new Optional(),
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array|Optional $requirements = new Optional(),
    ) {}

    /**
     * Every value of a new profile, as a change.
     */
    public static function fromCreateProfileData(CreateProfileData $data): self
    {
        return new self(
            $data->name,
            $data->program,
            $data->model,
            $data->effort,
            $data->brief,
            $data->access,
            $data->requirements,
        );
    }
}
