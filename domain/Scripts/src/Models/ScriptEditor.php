<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Agents\Models\Agent;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Concerns\IsReadOnly;
use App\Models\Support\Contracts\RootModel;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\Concerns\Api\ScriptEditorRelationApi;
use Domain\Scripts\Resources\ScriptEditorResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An agent seen as a script editor: the same record, with the bindings that make it the editor of a script.
 *
 * @property-read Collection<int, ScriptEditorBinding> $scriptEditorBindings
 * @property-read ScriptEditorBinding|null $currentScriptEditorBinding
 *
 * @mixin \Eloquent
 */
final class ScriptEditor extends Agent implements RootModel
{
    use IsReadOnly;
    use ScriptEditorRelationApi;

    protected $table = 'agents';

    // ----------[ Constructors ]----------

    /**
     * The agent seen as a script editor: the same record, read from what the agent already holds, with no query.
     */
    public static function createForAgent(Agent $agent): self
    {
        return new self()->newFromBuilder($agent->getRawOriginal());
    }

    // ----------[ Getters ]----------

    /**
     * The agent's own relationships, such as its sessions, keep naming it as the agent it is.
     */
    public function getForeignKey(): string
    {
        return 'agent_id';
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ScriptEditorResource
    {
        return ScriptEditorResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * Every binding that made this agent the editor of a script.
     *
     * @return HasMany<ScriptEditorBinding, $this>
     */
    public function scriptEditorBindings(): HasMany
    {
        return $this->hasMany(ScriptEditorBinding::class, 'actor_id')
            ->acrossActors()
            ->where('actor_type', Agent::storedType());
    }

    /**
     * The binding this agent edits through now.
     *
     * @return HasOne<ScriptEditorBinding, $this>
     */
    public function currentScriptEditorBinding(): HasOne
    {
        return $this->scriptEditorBindings()->one()->current();
    }

    // ----------[ Scopes ]----------

    /**
     * The editor the owner edits the script of the source with now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function editingScript(Builder $query, string $source, string $owner): void
    {
        $query->whereHas('currentScriptEditorBinding', static fn (Builder $binding) => $binding->scopes([
            'forSource' => [$source],
            'ofOwner' => [$owner],
        ]));
    }

    /**
     * The running editors whose idle deadline has passed, the one due first first, at most the limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function dueScriptEditor(Builder $query, CarbonImmutable $now, int $limit): void
    {
        $query->whereHas('currentScriptEditorBinding', static fn (Builder $binding) => $binding->scopes([
            'running',
            'dueAt' => [$now],
        ]))
            ->withMin('currentScriptEditorBinding as editor_due_at', 'due_at')
            ->oldest('editor_due_at')
            ->limit($limit);
    }
}
