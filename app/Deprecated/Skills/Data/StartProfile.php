<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use App\Deprecated\Sessions\Data\ProfileSnapshot;
use Spatie\LaravelData\Data;
use App\Deprecated\Skills\Data\SkillAvailability;

/**
 * The profile a session was started with, or the explicit state of a main agent started without one.
 *
 * @deprecated
 */
final class StartProfile extends Data
{
    public function __construct(
        public readonly ProfileSnapshot|null $snapshot,
        public readonly SkillAvailability $availability,
    ) {}

    public static function of(ProfileSnapshot $snapshot, SkillAvailability $availability): self
    {
        return new self($snapshot, $availability);
    }

    public function isProfileFree(): bool
    {
        return $this->snapshot === null;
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

}
