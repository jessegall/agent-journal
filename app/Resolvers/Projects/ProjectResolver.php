<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\Project;
use App\Resolvers\Projects\Concerns\ProjectResolverIdeSupport;
use App\Resolvers\Projects\Scopes\ProjectResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\IdListPage;
use Carbon\CarbonImmutable;

/**
 * The Project records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Project>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ProjectResolver<Project> one(string $id)
 * @method static ProjectResolver<Option<Project>> option(string $id)
 * @method static ProjectResolver<Collection<int, Project>> collection(string|iterable ...$ids)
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
