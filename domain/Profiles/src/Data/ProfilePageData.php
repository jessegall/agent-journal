<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\ShippedStateData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page of a profile shows and changes in place: its top, what its agents run on and start in, what they may
 * use, the checks before they stop and where each change is sent. A removed profile is not editable.
 */
#[TypeScript]
final class ProfilePageData extends JournalData
{
    /**
     * @param  ProfileTopData  $top
     * @param  ProfileAgentData  $agent
     * @param  ProfileImageData  $image
     * @param  ProfileAccessData  $access
     * @param  list<AddressRequestData>  $addressRequests  the addresses agents requested that wait for a user
     * @param  ProfileAccessChoicesData  $choices
     * @param  list<ProfileRequirementData>  $requirements
     * @param  bool  $isEditable
     * @param  string  $updateHref
     * @param  Option<PageActionData>  $resetModels  none unless the choices of a shipped profile were changed
     * @param  Option<PageActionData>  $resetSkills  none unless the skills of a shipped profile were changed
     * @param  ProfileSkillsData  $skills
     * @param  list<ProfileChoiceData>  $placeholders  the words a brief can name
     * @param  Option<ShippedStateData>  $shipped  none unless a shipped profile was changed
     */
    public function __construct(
        public readonly ProfileTopData $top,
        public readonly ProfileAgentData $agent,
        public readonly ProfileImageData $image,
        public readonly ProfileAccessData $access,
        #[DataCollectionOf(AddressRequestData::class)]
        public readonly array $addressRequests,
        public readonly ProfileAccessChoicesData $choices,
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array $requirements,
        public readonly bool $isEditable,
        public readonly string $updateHref,
        public readonly Option $resetModels,
        public readonly Option $resetSkills,
        public readonly ProfileSkillsData $skills,
        #[DataCollectionOf(ProfileChoiceData::class)]
        public readonly array $placeholders,
        public readonly Option $shipped,
    ) {}
}
