<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Access\Data\SessionAuthorization;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Enums\ActorAbility;
use App\Agents\Models\Agent;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ReadOnlyRelation;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Data\ScriptTestFrame;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Dtos\ScriptTestStepInput;
use Domain\Scripts\Events\ScriptTestProgressed;
use Domain\Scripts\Events\ScriptTestQueued;
use Domain\Scripts\Models\Concerns\Api\ScriptTestRunRelationApi;
use Domain\Scripts\Resources\ScriptTestRunResource;
use Domain\Scripts\Support\ScriptTestStart;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $source_key
 * @property int $source_revision
 * @property int $working_version
 * @property ScriptSource $script_source
 * @property CompiledScript $compiled
 * @property SessionAuthorization $authorization
 * @property AccessPolicy $access
 * @property ScriptScenario $scenario
 * @property ScriptTestFrame $frame
 * @property string $catalogue_digest
 * @property string $author_type
 * @property string $author_id
 * @property bool $cancelled
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ScriptEditorBinding|null $authorEditorBinding
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ScriptTestStep> $scriptTestSteps
 * @property-read int|null $script_test_steps_count
 * @property-read Collection<int, ScriptTestStep> $steps
 * @property-read int|null $steps_count
 * @property-read int $failed_steps_count read only after withFailedStepCount
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ScriptTestRun extends JournalModel implements RootModel
{
    use Linkable;
    use ScriptTestRunRelationApi;

    protected function casts(): array
    {
        return [
            'source_revision' => 'integer',
            'working_version' => 'integer',
            'script_source' => ScriptSource::class,
            'compiled' => CompiledScript::class,
            'authorization' => SessionAuthorization::class,
            'access' => AccessPolicy::class,
            'scenario' => ScriptScenario::class,
            'cancelled' => 'boolean',
            'frame' => ScriptTestFrame::class,
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(ScriptTestStart $start): self
    {
        $run = new self();
        $run->prepare($start);
        $run->saveAndAssert();
        $run->raise(new ScriptTestQueued($run->id, $run->source_key));
        $run->setRelation('steps', new Collection());

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Advances the run cursor past the step whose result was just saved.
     */
    public function advance(ScriptTestResult $result): void
    {
        $this->frame = $this->frame->after($result);
        $this->saveAndAssert();
        $this->raise(new ScriptTestProgressed($this->id, $this->source_key));
    }

    /**
     * Cancels a run with work remaining.
     */
    public function cancel(): void
    {
        if ($this->hasEnded()) {
            return;
        }

        $this->cancelled = true;
        $this->saveAndAssert();
        $this->raise(new ScriptTestProgressed($this->id, $this->source_key));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the run's author edits through an editor binding and is no longer bound to the run's profile.
     */
    public function wasEditorRemoved(): bool
    {
        $author = ActorReference::fromStored($this->author_type, $this->author_id);
        $binding = Option::fromValue($this->authorEditorBinding);
        $runBinding = $binding->filter($this->isForRunProfile(...));

        return ActorAbility::EditsScriptsThroughBinding->isHeldBy($author) && $runBinding->isEmpty();
    }

    // ----------[ Getters ]----------

    public function asResource(): ScriptTestRunResource
    {
        return ScriptTestRunResource::from($this);
    }

    /**
     * What the step at the index runs with.
     */
    public function stepInput(int $index): ScriptTestStepInput
    {
        $scenario = $this->scenario;
        $target = $this->frame->target();

        return new ScriptTestStepInput(
            $scenario->protocol,
            $scenario->steps[$index],
            $this->compiled,
            $this->authorization,
            $this->access,
            $target,
            $index + 1,
        );
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ScriptTestStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ScriptTestStep::class, 'run_id')->orderBy('ordinal');
    }

    /**
     * The author's current script editor binding, while the author edits through one.
     *
     * @return HasOne<ScriptEditorBinding, $this>
     */
    #[ReadOnlyRelation]
    public function authorEditorBinding(): HasOne
    {
        return $this->hasOne(ScriptEditorBinding::class, 'actor_id', 'author_id')
            ->acrossActors()->where('actor_type', Agent::storedType())->current();
    }

    /**
     * @return HasMany<ScriptTestStep, $this>
     */
    public function scriptTestSteps(): HasMany
    {
        return $this->hasMany(ScriptTestStep::class, 'run_id');
    }

    // ----------[ Internals ]----------

    private function isForRunProfile(ScriptEditorBinding $binding): bool
    {
        return $binding->source_key === $this->source_key;
    }

    private function prepare(ScriptTestStart $start): void
    {
        $this->source_key = $start->sourceKey;
        $this->source_revision = $start->sourceRevision;
        $this->working_version = $start->workingVersion;
        $this->script_source = $start->source;
        $this->compiled = $start->compiled;
        $this->authorization = $start->authorization;
        $this->access = $start->access;
        $this->scenario = $start->scenario;
        $this->catalogue_digest = $start->compiled->definitionDigest;
        $this->author_type = $start->author->type;
        $this->author_id = $start->author->id;
        $this->cancelled = false;
        $this->frame = ScriptTestFrame::begin();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSource(Builder $query, string $key): void
    {
        $query->where('source_key', $key);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('id');
    }

    /**
     * Counts the steps whose result did not match, read in the same query as the run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withFailedStepCount(Builder $query): void
    {
        $query->withCount(['steps as failed_steps_count' => fn (Builder $steps) => $steps->where('result->matches', false)]);
    }

    private function hasEnded(): bool
    {
        return $this->cancelled || $this->frame->nextOrdinal > count($this->scenario->steps);
    }
}
