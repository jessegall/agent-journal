<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Profiles\Models\Profile;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\ProfileSkillResolverMakers;
use App\Skills\Dtos\SkillKey;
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
}
