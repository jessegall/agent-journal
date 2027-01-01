<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Profiles\Data\ProfileSkillsData;

/**
 * Reads what a profile's agents read first, for a part of the journal that has such texts.
 */
interface ProfileSkillReader
{
    /**
     * The skills of the profile and those there are to add.
     *
     * @param  string  $profileId
     * @param  list<string>  $originalIds  the skills a changed profile had as it was shipped
     * @param  Option<string>  $words  what the name of a skill to add holds; none for any
     * @return ProfileSkillsData
     */
    public function read(
        string $profileId,
        array $originalIds = [],
        Option $words = new None(),
    ): ProfileSkillsData;

    /**
     * The id of the skill the journal ships under the key; none before it is written.
     *
     * @param  string  $key
     * @return list<string>
     */
    public function shippedIdsOf(string $key): array;
}
