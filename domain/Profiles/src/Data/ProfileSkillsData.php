<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The skills the page of a profile shows: those chosen for it, those there are to add, and how many every agent reads.
 */
#[TypeScript]
final class ProfileSkillsData extends JournalData
{
    /**
     * @param  list<ProfileSkillData>  $chosen
     * @param  list<ProfileSkillData>  $available
     * @param  list<ProfileSkillData>  $everyAgent
     * @param  Option<string>  $search  the words the skills to add were looked for with
     */
    public function __construct(
        #[DataCollectionOf(ProfileSkillData::class)]
        public readonly array $chosen = [],
        #[DataCollectionOf(ProfileSkillData::class)]
        public readonly array $available = [],
        #[DataCollectionOf(ProfileSkillData::class)]
        public readonly array $everyAgent = [],
        public readonly Option $search = new None(),
    ) {}
}
