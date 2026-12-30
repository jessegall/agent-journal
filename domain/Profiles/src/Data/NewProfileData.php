<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page of a new profile starts with and offers: what its agents run on, whether they only read, the
 * placeholders of its brief, and where it is made.
 */
#[TypeScript]
final class NewProfileData extends JournalData
{
    /**
     * @param  ProfileAgentData  $agent
     * @param  string  $model
     * @param  string  $effort
     * @param  ProfileAccessData  $access
     * @param  list<ProfileChoiceData>  $placeholders
     * @param  string  $createHref
     * @param  string  $name
     * @param  string  $description
     * @param  string  $brief
     * @param  list<DriverChoiceData>  $choices  the model and effort of each driver the form starts with
     */
    public function __construct(
        public readonly ProfileAgentData $agent,
        public readonly string $model,
        public readonly string $effort,
        public readonly ProfileAccessData $access,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $placeholders,
        public readonly string $createHref,
        public readonly string $name,
        public readonly string $description,
        public readonly string $brief,
        #[DataCollectionOf(DriverChoiceData::class)]
        public readonly array $choices = [],
    ) {}
}
