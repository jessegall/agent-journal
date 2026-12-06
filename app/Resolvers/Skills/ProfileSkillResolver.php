<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Profiles\Models\Profile;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Models\ProfileSkill;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileSkill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileSkill>
 *
 * @method ProfileSkillResolver one(string $id)
 * @method ProfileSkillResolver option(string $id)
 * @method ProfileSkillResolver collection(string ...$ids)
 * @method ProfileSkillResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection of(Profile $profile, SkillKey $key)
 * @method ProfileSkillResolver accessesFor(string $profileId)
 * @method ProfileSkillResolver accessesTo(SkillKey $key)
 * @method ProfileSkillResolver noAccessCounts()
 */
class ProfileSkillResolver extends ModelResolver
{
    /**
     * @return class-string<ProfileSkill>
     */
    public static function modelClass(): string
    {
        return ProfileSkill::class;
    }

    /**
     * The ProfileSkill records named of.
     *
     * @return ScopedRecordSelection<ProfileSkill>
     */
    protected static function scopeOf(Profile $profile, SkillKey $key): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProfile($profile->id)->ofSkill($key->key));
    }

    /**
     * Each skill whose access differs from the default for the profile, by skill key in key order.
     *
     * @return ProfileSkillResolver<array<string, SkillAccess>>
     */
    protected static function scopeAccessesFor(string $profileId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAccessesFor($query, $profileId));
    }

    /**
     * @param  JournalBuilder<ProfileSkill>  $query
     * @return array<string, SkillAccess>
     */
    private static function readAccessesFor(JournalBuilder $query, string $profileId): array
    {
        return $query->ofProfile($profileId)->bySkillKey()->limit(1000)->get()
            ->mapWithKeys(fn (ProfileSkill $record) => [$record->skill_key => $record->access])
            ->all();
    }

    /**
     * Each profile whose access to the skill differs from the default, by profile id.
     *
     * @return ProfileSkillResolver<array<string, SkillAccess>>
     */
    protected static function scopeAccessesTo(SkillKey $key): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAccessesTo($query, $key));
    }

    /**
     * @param  JournalBuilder<ProfileSkill>  $query
     * @return array<string, SkillAccess>
     */
    private static function readAccessesTo(JournalBuilder $query, SkillKey $key): array
    {
        return $query->ofSkill($key->key)->limit(1000)->get()
            ->mapWithKeys(fn (ProfileSkill $record) => [$record->profile_id => $record->access])
            ->all();
    }

    /**
     * How many profiles cannot load each skill, by skill key; a skill no profile is refused is left out.
     *
     * @return ProfileSkillResolver<array<string, int>>
     */
    protected static function scopeNoAccessCounts(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNoAccessCounts($query));
    }

    /**
     * @param  JournalBuilder<ProfileSkill>  $query
     * @return array<string, int>
     */
    private static function readNoAccessCounts(JournalBuilder $query): array
    {
        return $query->refused()->limit(10000)->get()
            ->countBy(fn (ProfileSkill $record) => $record->skill_key)
            ->all();
    }
}
