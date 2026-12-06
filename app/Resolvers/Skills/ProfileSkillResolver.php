<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Profiles\Models\Profile;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\ProfileSkillResolverMakers;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Models\ProfileSkill;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileSkill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileSkill>
 *
 * @method static ScopedRecords<ProfileSkill, ProfileSkillResolver<ProfileSkill> & RecordResolver<ProfileSkill>, ProfileSkillResolver<Option<ProfileSkill>> & OptionResolver<ProfileSkill>, ProfileSkillResolver<Collection<int, ProfileSkill>> & CollectionResolver<ProfileSkill>, ProfileSkillResolver<LengthAwarePaginator<int, ProfileSkill>> & PaginatorResolver<ProfileSkill>> of(Profile $profile, SkillKey $key)
 */
class ProfileSkillResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileSkillResolverMakers<T>
     */
    use ProfileSkillResolverMakers;

    /**
     * The ProfileSkill records named of.
     *
     * @return ScopedRecords<ProfileSkill, ProfileSkillResolver<ProfileSkill> & RecordResolver<ProfileSkill>, ProfileSkillResolver<Option<ProfileSkill>> & OptionResolver<ProfileSkill>, ProfileSkillResolver<Collection<int, ProfileSkill>> & CollectionResolver<ProfileSkill>, ProfileSkillResolver<LengthAwarePaginator<int, ProfileSkill>> & PaginatorResolver<ProfileSkill>>
     */
    protected static function scopeOf(Profile $profile, SkillKey $key): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProfile($profile->id)->ofSkill($key->key));
    }

    /**
     * Each skill whose access differs from the default for the profile, by skill key in key order.
     *
     * @return ProfileSkillResolver<array<string, SkillAccess>>
     */
    public static function accessesOf(string $profileId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readAccessesOf($query, $profileId));
    }

    /**
     * @param  JournalBuilder<ProfileSkill>  $query
     * @return array<string, SkillAccess>
     */
    private static function readAccessesOf(JournalBuilder $query, string $profileId): array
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
    public static function accessesTo(SkillKey $key): self
    {
        return new self(static fn (JournalBuilder $query) => self::readAccessesTo($query, $key));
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
    public static function noAccessCounts(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNoAccessCounts($query));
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
