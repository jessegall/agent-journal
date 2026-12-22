<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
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
     */
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
        public readonly AccountProvider $driver,
        #[Max(64)]
        public readonly string $model,
        #[Present, InstructionText]
        public readonly string $brief,
        #[Max(32)]
        public readonly string|Optional $effort = new Optional(),
        public readonly bool $isMainAgent = false,
        public readonly ProfileAccessData|Optional $access = new Optional(),
        #[DistinctNames]
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array|Optional $requirements = new Optional(),
        public readonly array|Optional $excludedInstructions = new Optional(),
        #[Max(26)]
        public readonly string|Optional $toolkitImageId = new Optional(),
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
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
