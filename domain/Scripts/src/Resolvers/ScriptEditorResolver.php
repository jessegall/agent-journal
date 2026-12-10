<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Resolvers\Concerns\ScriptEditorResolverIdeSupport;
use Domain\Scripts\Resolvers\Scopes\ScriptEditorResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;
use App\Support\IdListPage;

/**
 * The script editor records a caller may read: every method reads within them. The standard makers stand on
 * ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptEditor>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ScriptEditorResolver<ScriptEditor> one(string $id)
 * @method static ScriptEditorResolver<Option<ScriptEditor>> option(string $id)
 * @method static ScriptEditorResolver<Collection<int, ScriptEditor>> collection(string|iterable ...$ids)
 * @method ScriptEditorResolver<T> byId(string $id)
 * @method ScriptEditorResolver<T> byIds(list<string> $ids)
 * @method ScriptEditorResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ScriptEditorResolver<T> ignoringMissing()
 * @method ScriptEditorResolver<T> editingScript(string $source, string $owner)
 * @method ScriptEditorResolver<T> dueScriptEditor(CarbonImmutable $now, int $limit)
 * @method ScriptEditorResolver<T> unretiredOnIdPage(IdListPage $page)
 * @method ScriptEditorResolver<T> byName()
 * @method ScriptEditorResolver<T> activeMemberOfInbox(string $inboxId)
 * @method ScriptEditorResolver<T> listedChildrenOf(string $agentId)
 * @method ScriptEditorResolver<T> subagentListOf(string $agentId)
 * @method ScriptEditorResolver<T> projectRemovalBatch(string $projectId)
 * @method ScriptEditorResolver<T> assignedListingIn(string $projectId)
 * @method ScriptEditorResolver<T> otherListingOutside(string $projectId)
 * @method ScriptEditorResolver<T> oldestFirst()
 * @method ScriptEditorResolver<T> newestFirst()
 * @method ScriptEditorResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ScriptEditorResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ScriptEditorResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ScriptEditorResolver<T> forAgent(string $agentId)
 * @method ScriptEditorResolver<T> forAgentSession(string $agentSessionId)
 * @method ScriptEditorResolver<T> ofProject(string $projectId)
 * @method ScriptEditorResolver<T> ofDefaultInbox(string $defaultInboxId)
 * @method ScriptEditorResolver<T> ofParentAgent(string $parentAgentId)
 */
class ScriptEditorResolver extends ModelResolver
{
    /**
     * @return class-string<ScriptEditor>
     */
    public static function modelClass(): string
    {
        return ScriptEditor::class;
    }
}
