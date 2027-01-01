<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Instructions\Attributes\InstructionText;
use Domain\Profiles\Attributes\DistinctNames;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * What a new profile is made with.
 */
final class CreateProfileData extends CommandData
{
    use ReadsEmptyTexts;

    /**
     * @param  string  $name
     * @param  AccountProvider  $driver
     * @param  string  $model
     * @param  string  $brief
     * @param  string|Optional  $effort
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData|Optional  $access
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions  the instructions an agent on the profile is not given
     * @param  string|Optional  $toolkitImageId  the image its agents start on, blank for the bare agent image
     * @param  list<DriverChoiceData>|Optional  $choices
     * @param  list<string>|Optional  $skillIds
     */
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
        public readonly AccountProvider $driver,
        #[Max(64)]
        #[ChildValue]
        public readonly string $model,
        #[Present, InstructionText]
        public readonly string $brief,
        #[Max(32)]
        #[ChildValue]
        public readonly string|Optional $effort = new Optional(),
        public readonly bool $isMainAgent = false,
        public readonly ProfileAccessData|Optional $access = new Optional(),
        #[DistinctNames]
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array|Optional $requirements = new Optional(),
        public readonly array|Optional $excludedInstructions = new Optional(),
        #[Max(26)]
        public readonly string|Optional $toolkitImageId = new Optional(),
        #[ChildValue]
        #[DataCollectionOf(DriverChoiceData::class)]
        public readonly array|Optional $choices = new Optional(),
        #[Trimmed]
        #[Max(100)]
        public readonly string|Optional $description = new Optional(),
        public readonly array|Optional $skillIds = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  AccountProvider  $driver
     * @param  string  $model
     * @param  string  $brief
     * @param  string|Optional  $effort
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData|Optional  $access
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     * @param  string|Optional  $toolkitImageId
     * @param  list<DriverChoiceData>|Optional  $choices  the model and effort for drivers beside the preferred one
     * @param  string|Optional  $description  what the profile is for, in a line for people; blank for none
     * @param  list<string>|Optional  $skillIds  the skills its agents read first
     * @return static
     */
    public static function new(
        string $name,
        AccountProvider $driver,
        string $model,
        string $brief,
        string|Optional $effort = new Optional(),
        bool $isMainAgent = false,
        ProfileAccessData|Optional $access = new Optional(),
        array|Optional $requirements = new Optional(),
        array|Optional $excludedInstructions = new Optional(),
        string|Optional $toolkitImageId = new Optional(),
        array|Optional $choices = new Optional(),
        string|Optional $description = new Optional(),
        array|Optional $skillIds = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
