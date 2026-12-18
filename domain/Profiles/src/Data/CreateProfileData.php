<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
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
final class CreateProfileData extends JournalData
{
    /**
     * @param  string  $name
     * @param  AccountProvider  $program
     * @param  string  $model
     * @param  string  $brief
     * @param  string|Optional  $effort
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData|Optional  $access
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions  the instructions an agent on the profile is not given
     */
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
        public readonly AccountProvider $program,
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
    ) {}

    /**
     * A profile of the values given, the program by its object or its key and the access by its Data or its values.
     *
     * @param  string  $name
     * @param  AccountProvider|string  $program
     * @param  string  $model
     * @param  string  $brief
     * @param  string|Optional  $effort
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData|array<string, mixed>|Optional  $access
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     * @return self
     */
    public static function of(
        string $name,
        AccountProvider|string $program,
        string $model,
        string $brief,
        string|Optional $effort = new Optional(),
        bool $isMainAgent = false,
        ProfileAccessData|array|Optional $access = new Optional(),
        array|Optional $requirements = new Optional(),
        array|Optional $excludedInstructions = new Optional(),
    ): self {
        return self::from([
            'name' => $name,
            'program' => $program,
            'model' => $model,
            'brief' => $brief,
            'effort' => $effort,
            'isMainAgent' => $isMainAgent,
            'access' => $access,
            'requirements' => $requirements,
            'excludedInstructions' => $excludedInstructions,
        ]);
    }
}
