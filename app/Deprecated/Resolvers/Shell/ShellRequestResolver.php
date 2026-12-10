<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Shell;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellRequest>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ShellRequestResolver<T> byId(string $id)
 * @method ShellRequestResolver<T> byIds(list<string> $ids)
 * @method ShellRequestResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ShellRequestResolver<T> ignoringMissing()
 * @method ShellRequestResolver<T> withOperation(string $operation)
 * @method ShellRequestResolver<T> forOperation(string $operation, string $bindingDigest)
 * @method ShellRequestResolver<T> newestFirst()
 * @method ShellRequestResolver<T> stillOpen()
 * @method ShellRequestResolver<T> byActor(ActorReference $actor)
 * @method ShellRequestResolver<T> acrossProjects()
 * @method ShellRequestResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ShellRequestResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ShellRequestResolver<T> oldestFirst()
 * @method ShellRequestResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ShellRequestResolver<T> ofProject(string $projectId)
 * @method ShellRequestResolver<T> forRuleProposal(string $ruleProposalId)
 *
 * @deprecated
 */
class ShellRequestResolver extends ModelResolver
{
    /**
     * @return class-string<ShellRequest>
     */
    public static function modelClass(): string
    {
        return ShellRequest::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ShellRequestResolver<ShellRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ShellRequestResolver<Option<ShellRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShellRequestResolver<Collection<int, ShellRequest>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
