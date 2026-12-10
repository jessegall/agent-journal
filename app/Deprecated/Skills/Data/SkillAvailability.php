<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Enums\SkillAccess;
use App\Deprecated\Skills\Shipped\JournalSkill;
use Spatie\LaravelData\Data;

/**
 * Which skills a session may be given and must read: the skills switched off for the whole journal, and what the
 * session's profile has of each skill where it differs from the default access. The journal's own skill is always on.
 *
 * @deprecated
 */
final class SkillAvailability extends Data
{
    /**
     * @param  list<string>  $disabledKeys
     * @param  array<string, SkillAccess>  $accesses  by skill key; a skill missing here has the default access
     */
    private function __construct(
        private readonly array $disabledKeys,
        private readonly array $accesses,
    ) {}

    /**
     * @param  list<string>  $disabledKeys
     * @param  array<string, SkillAccess>  $accesses
     */
    public static function of(array $disabledKeys, array $accesses): self
    {
        return new self($disabledKeys, $accesses);
    }

    /**
     * Every skill on and given, as before any switch or access was set.
     */
    public static function everything(): self
    {
        return new self([], []);
    }

    /**
     * Why the skill is not given: switched off, or not assigned to the profile; null when it may be given.
     */
    public function exclusionOf(SkillKey $key): string|null
    {
        if ($this->isJournalSkill($key)) {
            return null;
        }

        if ($this->isDisabledKey($key)) {
            return 'disabled';
        }

        if ($this->accessOf($key->key) === SkillAccess::None) {
            return 'not-assigned';
        }

        return null;
    }

    /**
     * The skills the profile's agents must read at the start, leaving out any switched off.
     *
     * @return list<string>
     */
    public function mandatoryKeys(): array
    {
        $accesses = array_filter(
            $this->accesses,
            fn (SkillAccess $access) => $access === SkillAccess::Mandatory,
        );

        $mandatory = array_keys($accesses);

        $enabled = array_diff($mandatory, $this->disabledKeys);

        return array_values($enabled);
    }

    private function accessOf(string $key): SkillAccess
    {
        return $this->accesses[$key] ?? SkillAccess::Access;
    }

    private function isDisabledKey(SkillKey $key): bool
    {
        return in_array($key->key, $this->disabledKeys, true);
    }

    private function isJournalSkill(SkillKey $key): bool
    {
        return $key->key === new JournalSkill()->key();
    }
}
