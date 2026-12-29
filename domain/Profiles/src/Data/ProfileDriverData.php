<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A driver a profile can run on, with the models and efforts it offers.
 */
#[TypeScript]
final class ProfileDriverData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  DriverMarkData  $mark
     * @param  list<ProfileChoiceData>  $models
     * @param  list<ProfileChoiceData>  $efforts
     * @param  string  $defaultEffort  the effort an agent starts with on the driver unless another is chosen
     * @param  string  $model  the model the profile has for the driver
     * @param  string  $effort  the effort the profile has for the driver
     * @param  Option<string>  $usedUp  that no usage is left there, and until when
     * @param  bool  $runsNow  whether agents run here now, as the preferred driver has no usage left
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly DriverMarkData $mark,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $models,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $efforts,
        public readonly string $defaultEffort,
        public readonly string $model,
        public readonly string $effort,
        public readonly Option $usedUp = new None(),
        public readonly bool $runsNow = false,
    ) {}

    /**
     * The driver with that no usage is left there, or that agents run there for now.
     *
     * @param  Option<string>  $usedUp
     * @param  bool  $runsNow
     * @return static
     */
    public function withUsage(Option $usedUp, bool $runsNow): static
    {
        return clone ($this, [
            'usedUp' => $usedUp,
            'runsNow' => $runsNow,
        ]);
    }
}
