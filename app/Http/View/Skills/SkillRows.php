<?php

declare(strict_types=1);

namespace App\Http\View\Skills;

use App\Models\Profiles\Profile;
use App\Models\Skills\DisabledSkill;
use App\Models\Skills\ProfileSkill;
use App\Skills\Contracts\SkillResolver;
use App\Skills\Enums\SkillOrigin;
use App\Skills\Shipped\JournalSkill;
use App\Skills\Values\SkillEntry;

/**
 * Every skill of the catalogue as a row of the Skills page and of a profile's skills: whether it is on, where it comes
 * from, and how many profiles can load it.
 */
final readonly class SkillRows
{
    public const int PROFILES = 100;

    public function __construct(private SkillResolver $catalogue) {}

    /**
     * @return list<SkillRow>
     */
    public function all(): array
    {
        $disabled = DisabledSkill::resolveKeys();
        $refused = ProfileSkill::resolveNoAccessCounts();
        $profiles = count(Profile::findListed(self::PROFILES));

        return array_map(
            fn (SkillEntry $entry) => $this->rowOf($entry, $disabled, $profiles - ($refused[$entry->key->key] ?? 0)),
            $this->catalogue->all(),
        );
    }

    /**
     * @param  list<string>  $disabled
     */
    public function rowOf(SkillEntry $entry, array $disabled, int $profileCount): SkillRow
    {
        $isAlwaysOn = $entry->key->key === new JournalSkill()->key();

        return new SkillRow(
            $entry->key->key,
            $entry->description,
            $this->sourceOf($entry),
            $profileCount,
            $isAlwaysOn || ! in_array($entry->key->key, $disabled, true),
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
