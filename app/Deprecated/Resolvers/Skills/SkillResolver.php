<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Skills;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Skill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Skill>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SkillResolver<T> byId(string $id)
 * @method SkillResolver<T> byIds(list<string> $ids)
 * @method SkillResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SkillResolver<T> ignoringMissing()
 * @method SkillResolver<T> visibleIn(string $environment)
 * @method SkillResolver<T> withKey(SkillKey $key)
 * @method SkillResolver<T> numberedInJournal(int $number)
 * @method SkillResolver<T> withReference(string|int $reference)
 * @method SkillResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SkillResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SkillResolver<T> oldestFirst()
 * @method SkillResolver<T> newestFirst()
 * @method SkillResolver<T> updatedSince(CarbonImmutable $moment)
 * @method SkillResolver<T> ofNumberGroup(string $numberGroupId)
 * @method SkillResolver<T> forSkillRequest(string $skillRequestId)
 *
 * @deprecated
 */
class SkillResolver extends ModelResolver
{
    /**
     * @return class-string<Skill>
     */
    public static function modelClass(): string
    {
        return Skill::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SkillResolver<Skill>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SkillResolver<Option<Skill>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SkillResolver<Collection<int, Skill>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SkillResolver<LengthAwarePaginator<int, Skill>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The skill with this journal number.
     *
     * @return ScopedRecordSelection<Skill>
     */
    public static function numbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }
}
