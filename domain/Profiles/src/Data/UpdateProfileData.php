<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Instructions\Attributes\InstructionText;
use Domain\Profiles\Attributes\DistinctNames;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a profile; a field left out is not changed.
 */
final class UpdateProfileData extends CommandData
{
    /**
     * @param  string|Optional  $name
     * @param  AccountProvider|Optional  $program
     * @param  string|Optional  $model
     * @param  string|Optional  $effort
     * @param  string|Optional  $brief
     * @param  ProfileAccessData|Optional  $access
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        public readonly AccountProvider|Optional $program = new Optional(),
        #[Max(64)]
        public readonly string|Optional $model = new Optional(),
        #[Max(32)]
        public readonly string|Optional $effort = new Optional(),
        #[InstructionText]
        public readonly string|Optional $brief = new Optional(),
        public readonly ProfileAccessData|Optional $access = new Optional(),
        #[DistinctNames]
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array|Optional $requirements = new Optional(),
        public readonly array|Optional $excludedInstructions = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Optional  $name
     * @param  AccountProvider|Optional  $program
     * @param  string|Optional  $model
     * @param  string|Optional  $effort
     * @param  string|Optional  $brief
     * @param  ProfileAccessData|Optional  $access
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     * @return static
     */
    public static function new(
        string|Optional $name = new Optional(),
        AccountProvider|Optional $program = new Optional(),
        string|Optional $model = new Optional(),
        string|Optional $effort = new Optional(),
        string|Optional $brief = new Optional(),
        ProfileAccessData|Optional $access = new Optional(),
        array|Optional $requirements = new Optional(),
        array|Optional $excludedInstructions = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Every value of a new profile, as a change.
     */
    public static function fromCreateProfileData(CreateProfileData $data): self
    {
        return self::new(
            $data->name,
            $data->program,
            $data->model,
            $data->effort,
            $data->brief,
            $data->access,
            $data->requirements,
            $data->excludedInstructions,
        );
    }
}
