<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Projects;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Support\IdListPage;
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
 * The Project records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Project>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ProjectResolver<T> byId(string $id)
 * @method ProjectResolver<T> byIds(list<string> $ids)
 * @method ProjectResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProjectResolver<T> ignoringMissing()
 * @method ProjectResolver<T> catalogueIdPage(IdListPage $page)
 * @method ProjectResolver<T> holdingRemovingWorktrees()
 * @method ProjectResolver<T> havingLinkedFolder()
 * @method ProjectResolver<T> holdingLinkedFolderKey(string $digest)
 * @method ProjectResolver<T> listed()
 * @method ProjectResolver<T> withKey(string $key)
 * @method ProjectResolver<T> selectedBy(string $selectionKey)
 * @method ProjectResolver<T> withFolderName(string $folderName)
 * @method ProjectResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProjectResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProjectResolver<T> oldestFirst()
 * @method ProjectResolver<T> newestFirst()
 * @method ProjectResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ProjectResolver<T> forActivityEntry(string $activityEntryId)
 * @method ProjectResolver<T> forAgent(string $agentId)
 * @method ProjectResolver<T> forClassificationRule(string $classificationRuleId)
 * @method ProjectResolver<T> forProjectFolder(string $projectFolderId)
 * @method ProjectResolver<T> forModuleRuleBundle(string $moduleRuleBundleId)
 * @method ProjectResolver<T> forProcessRun(string $processRunId)
 * @method ProjectResolver<T> forRuleProposal(string $ruleProposalId)
 * @method ProjectResolver<T> forShare(string $shareId)
 * @method ProjectResolver<T> forShellCommandClassification(string $shellCommandClassificationId)
 * @method ProjectResolver<T> forShellRequest(string $shellRequestId)
 * @method ProjectResolver<T> forLink(string $linkId)
 *
 * @deprecated
 */
class ProjectResolver extends ModelResolver
{
    /**
     * @return class-string<Project>
     */
    public static function modelClass(): string
    {
        return Project::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ProjectResolver<Project>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProjectResolver<Option<Project>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProjectResolver<Collection<int, Project>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProjectResolver<LengthAwarePaginator<int, Project>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The journal's own project, none before it is made.
     *
     * @return ProjectResolver<Option<Project>>
     */
    public static function localWhenMade(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLocalWhenMade($query));
    }

    /**
     * @param  JournalBuilder<Project>  $query
     * @return Option<Project>
     */
    private static function readLocalWhenMade(JournalBuilder $query): Option
    {
        return Option::fromValue($query->withKey(Project::localKey())->first());
    }
}
