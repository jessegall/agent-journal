<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\ScriptEditor;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The script editor records a caller may read: every method reads within them. The standard makers stand on
 * ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptEditor>
 *
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ScriptEditorResolver<ScriptEditor>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ScriptEditorResolver<Option<ScriptEditor>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ScriptEditorResolver<Collection<int, ScriptEditor>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ScriptEditorResolver<LengthAwarePaginator<int, ScriptEditor>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
