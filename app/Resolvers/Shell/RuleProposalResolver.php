<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Shell\Concerns\RuleProposalResolverIdeSupport;
use App\Resolvers\Shell\Scopes\RuleProposalResolverScopes;
use App\Shell\Models\RuleProposal;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The RuleProposal records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RuleProposal>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static RuleProposalResolver<RuleProposal> one(string $id)
 * @method static RuleProposalResolver<Option<RuleProposal>> option(string $id)
 * @method static RuleProposalResolver<Collection<int, RuleProposal>> collection(string|iterable ...$ids)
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
}
