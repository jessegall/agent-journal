<?php

declare(strict_types=1);

namespace App\Skills\Data;

use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileSnapshot;
use App\Skills\Dtos\AccessRequirement;
use Spatie\LaravelData\Data;

/**
 * The profile a session was started with, or the explicit state of a main agent started without one.
 */
final class StartProfile extends Data
{
    private function __construct(
        public readonly ProfileSnapshot|null $snapshot,
        public readonly SkillAvailability $availability,
    ) {}

    public static function of(ProfileSnapshot $snapshot, SkillAvailability $availability): self
    {
        return new self($snapshot, $availability);
    }

    public static function profileFree(SkillAvailability $availability): self
    {
        return new self(null, $availability);
    }

    public function isProfileFree(): bool
    {
        return $this->snapshot === null;
    }

    /**
     * Whether the pinned profile grants the requirement; a session started without one is granted nothing.
     */
    public function grants(AccessRequirement $requirement): bool
    {
        return $this->snapshot !== null
            && $this->snapshot->authorization->grants($requirement->policy, $requirement->access);
    }

    /**
     * @param  list<ProfileBase>  $bases
     */
    public function startsFromAnyOf(array $bases): bool
    {
        return $this->snapshot !== null
            && $this->startsFrom($bases);
    }

    /**
     * @param  list<string>  $keys
     */
    public function hasKeyIn(array $keys): bool
    {
        return $this->snapshot !== null && in_array($this->snapshot->key->key, $keys, true);
    }

    /**
     * The skills the profile's agents must read at the start, leaving out any switched off.
     *
     * @return list<string>
     */
    public function requiredSkills(): array
    {
        return $this->availability->mandatoryKeys();
    }

    /**
     * The profile's key and revision, such as reviewer@3, or null for a session started without one.
     */
    public function revisionText(): string|null
    {
        if ($this->snapshot === null) {
            return null;
        }

        return $this->snapshot->key->key.'@'.$this->snapshot->revision;
    }

    /**
     * @param  list<ProfileBase>  $bases
     */
    private function startsFrom(array $bases): bool
    {
        return array_any($bases, fn (ProfileBase $base) => $base->is($this->snapshot->base));
    }
}
