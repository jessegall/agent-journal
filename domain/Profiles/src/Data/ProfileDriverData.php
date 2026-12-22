<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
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
     * @param  list<ProfileChoiceData>  $models
     * @param  list<ProfileChoiceData>  $efforts
     * @param  string  $defaultEffort  the effort an agent starts with on the driver unless another is chosen
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $models,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $efforts,
        public readonly string $defaultEffort,
    ) {}
}
