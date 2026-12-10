<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Shell;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Models\RuleProposal;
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
 * The RuleProposal records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RuleProposal>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method RuleProposalResolver<T> byId(string $id)
 * @method RuleProposalResolver<T> byIds(list<string> $ids)
 * @method RuleProposalResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method RuleProposalResolver<T> ignoringMissing()
 * @method RuleProposalResolver<T> requestedInProject(string $projectId, ActorReference $author, string $requestId)
 * @method RuleProposalResolver<T> ofShellRequest(string $shellRequestId)
 * @method RuleProposalResolver<T> acrossProjects()
 * @method RuleProposalResolver<T> createdBefore(CarbonImmutable $moment)
 * @method RuleProposalResolver<T> createdAfter(CarbonImmutable $moment)
 * @method RuleProposalResolver<T> oldestFirst()
 * @method RuleProposalResolver<T> newestFirst()
 * @method RuleProposalResolver<T> updatedSince(CarbonImmutable $moment)
 * @method RuleProposalResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class RuleProposalResolver extends ModelResolver
{
    /**
     * @return class-string<RuleProposal>
     */
    public static function modelClass(): string
    {
        return RuleProposal::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return RuleProposalResolver<RuleProposal>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return RuleProposalResolver<Option<RuleProposal>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return RuleProposalResolver<Collection<int, RuleProposal>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return RuleProposalResolver<LengthAwarePaginator<int, RuleProposal>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
