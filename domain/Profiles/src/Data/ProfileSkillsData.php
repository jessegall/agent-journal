<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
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
     */
    public function __construct(
        #[DataCollectionOf(ProfileSkillData::class)]
        public readonly array $chosen = [],
        #[DataCollectionOf(ProfileSkillData::class)]
        public readonly array $available = [],
        #[DataCollectionOf(ProfileSkillData::class)]
        public readonly array $everyAgent = [],
    ) {}
}
