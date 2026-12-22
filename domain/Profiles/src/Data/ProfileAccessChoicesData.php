<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Everything a profile can allow its agents: the driver's tools, the journal's tools and each grant.
 */
#[TypeScript]
final class ProfileAccessChoicesData extends JournalData
{
    /**
     * @param  list<ProfileChoiceData>  $tools
     * @param  list<ProfileChoiceData>  $journalTools
     * @param  list<ProfileGrantChoicesData>  $grants
     */
    public function __construct(
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $tools,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $journalTools,
        #[DataCollectionOf(ProfileGrantChoicesData::class)]
        public readonly array $grants,
    ) {}
}
