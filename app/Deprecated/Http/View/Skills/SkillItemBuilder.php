<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Skills;

use App\Deprecated\Resolvers\Skills\DisabledSkillKeysResolver;
use App\Deprecated\Sessions\Contracts\ProfileSettingsReader;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SkillEntry;
use App\Deprecated\Skills\Enums\SkillAccess;
use App\Deprecated\Skills\Enums\SkillOrigin;
use App\Deprecated\Skills\Shipped\JournalSkill;
use App\Deprecated\Skills\Support\SkillAccessesOfProfile;
use PhpOption\Option;
use App\Deprecated\Http\View\Skills\SkillItem;

/**
 * Every skill of the catalogue as a row of the Skills page and of a profile's skills: whether it is on, where it comes
 * from, and how many profiles can load it.
 *
 * @deprecated
 */
final readonly class SkillItemBuilder
{
    public function __construct(

        private SkillCatalogue $catalogue,
        private ProfileSettingsReader $profiles,

    ) {}

    /**
     * @return list<SkillItem>
     */
    public function all(): array
    {
        $disabled = DisabledSkillKeysResolver::all()->resolve();
        $listed = $this->profiles->skillChoices();
        $refused = $this->refusedCountsOf($listed);
        $profiles = count($listed);

        return array_map(
            fn (SkillEntry $entry) => $this->itemOf($entry, $disabled, $this->profileCountWith($entry, $profiles, $refused)),
            $this->catalogue->all(),
        );
    }

    /**
     * How many of the profiles may use the skill: all but those refused it.
     *
     * @param  array<string, int>  $refused
     */
    private function profileCountWith(SkillEntry $entry, int $profiles, array $refused): int
    {
        $refusedCount = Option::fromArraysValue($refused, $entry->key->key)->getOrElse(0);

        return $profiles - $refusedCount;
    }

    /**
     * @param  list<string>  $disabled
     */
    public function itemOf(SkillEntry $entry, array $disabled, int $profileCount): SkillItem
    {
        $isAlwaysOn = $entry->key->key === new JournalSkill()->key();

        $source = $this->sourceOf($entry);

        $isOn = $isAlwaysOn || ! in_array($entry->key->key, $disabled, true);

        return new SkillItem(
            $entry->key->key,
            $entry->description,
            $source,
            $profileCount,
            $isOn,
            $isAlwaysOn,
        );
    }

    private function sourceOf(SkillEntry $entry): string
    {
        return match ($entry->origin) {
            SkillOrigin::Shipped => "Ships with the journal · {$entry->owner}",
            SkillOrigin::Stored => 'Made in this journal',
        };
    }

    /**
     * How many of the profiles refuse each skill, by skill key.
     *
     * @param  list<SkillAccessesOfProfile>  $profiles
     * @return array<string, int>
     */
    private function refusedCountsOf(array $profiles): array
    {
        $refused = [];

        foreach ($profiles as $profile) {
            foreach ($profile->accesses as $key => $access) {
                if ($access === SkillAccess::None) {
                    $refused[] = $key;
                }
            }
        }

        return array_count_values($refused);
    }
}
