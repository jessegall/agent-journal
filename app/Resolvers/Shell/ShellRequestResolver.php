<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Shell\Concerns\ShellRequestResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ShellRequestResolverScopes;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The ShellRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellRequest>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ShellRequestResolver<ShellRequest> one(string $id)
 * @method static ShellRequestResolver<Option<ShellRequest>> option(string $id)
 * @method static ShellRequestResolver<Collection<int, ShellRequest>> collection(string|iterable ...$ids)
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
}
