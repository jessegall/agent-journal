<?php

declare(strict_types=1);

namespace App\Http\View\Skills;

use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Skills\DisabledSkillResolver;
use App\Resolvers\Skills\ProfileSkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Enums\SkillOrigin;
use App\Skills\Shipped\JournalSkill;
use PhpOption\Option;

/**
 * Every skill of the catalogue as a row of the Skills page and of a profile's skills: whether it is on, where it comes
 * from, and how many profiles can load it.
 */
final readonly class SkillItemBuilder
{
    public const int PROFILES = 100;

    public function __construct(private SkillRepository $catalogue) {}

    /**
     * @return list<SkillItem>
     */
    public function all(): array
    {
        $disabled = DisabledSkillResolver::keys()->resolve();
        $refused = ProfileSkillResolver::noAccessCounts()->resolve();
        $profiles = count(array_values(ProfileResolver::listed(self::PROFILES)->many()->resolve()->all()));

        return array_map(
            fn (SkillEntry $entry) => $this->itemOf($entry, $disabled, $profiles - (Option::fromArraysValue($refused, $entry->key->key)->getOrElse(0))),
            $this->catalogue->all(),
        );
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
}
