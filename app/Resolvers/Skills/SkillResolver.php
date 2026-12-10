<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Skills\Concerns\SkillResolverIdeSupport;
use App\Resolvers\Skills\Scopes\SkillResolverScopes;
use App\Skills\Models\Skill;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Skills\Dtos\SkillKey;
use Carbon\CarbonImmutable;

/**
 * The Skill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Skill>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static SkillResolver<Skill> one(string $id)
 * @method static SkillResolver<Option<Skill>> option(string $id)
 * @method static SkillResolver<Collection<int, Skill>> collection(string|iterable ...$ids)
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
     * The skill with this journal number.
     *
     * @return ScopedRecordSelection<Skill>
     */
    public static function numbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }
}
