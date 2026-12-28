<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Domain\Scripts\Data\ScriptTestCaseData;
use Domain\Scripts\Data\ScriptTestResultData;
use Domain\Scripts\Dto\TestedSource;
use Domain\Scripts\Events\ScriptTestRunCreated;
use Domain\Scripts\Models\Concerns\Api\ScriptTestRunRelationApi;
use Domain\Scripts\Resources\ScriptTestRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;

/**
 * One test run of a script: its number, the source it ran and what came of each case.
 *
 * @property string $id
 * @property string $script_id
 * @property string $actor_id
 * @property int $number
 * @property string $source
 * @property DataCollection<int, ScriptTestResultData> $results
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Script $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> replaced()
 * @method static \App\Engine\Domains\ModelQuery<static> startedLastFirst()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('script_test_runs')]
final class ScriptTestRun extends ChildModel implements Prunable
{
    use BelongsToOneActor;
    use ScriptTestRunRelationApi;

    /**
     * The key of the setting that holds how many test runs of scripts are kept.
     */
    public const string KEPT = 'scripts.test_runs_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['results' => DataCollection::asCast(ScriptTestResultData::class)];
    }

    // ----------[ Constructors ]----------

    /**
     * A new test run of the script, numbered one past its last.
     *
     * @param  Script  $script
     * @param  Actor  $actor
     * @param  list<ScriptTestResultData>  $results
     * @param  TestedSource  $source
     * @return self
     */
    public static function create(Script $script, Actor $actor, array $results, TestedSource $source): self
    {
        $run = new self();

        $run->setScript($script);

        $run->setActor($actor);

        $newest = $script->firstNewestTestRun()->map(static fn (self $last): int => $last->number);

        $run->number = $newest->getOrElse(0) + 1;
        $run->source = $source->text();
        $run->results = DataCollection::of(ScriptTestResultData::class, $results);

        $run->save();

        $run->raise(new ScriptTestRunCreated($script->id, $run->id));

        return $run;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Script, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Script::class, 'script_id');
    }

    // ----------[ Getters ]----------

    /**
     * The test runs, but the newest of each script: the next one is numbered after it.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::queryUnder(Script::query())->replaced()->startedLastFirst();
    }

    /**
     * The cases the run went through, so it can be run again.
     *
     * @return list<ScriptTestCaseData>
     */
    public function cases(): array
    {
        $cases = [];

        foreach ($this->results as $result) {
            $cases[] = $result->case;
        }

        return $cases;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ScriptTestRunResource
    {
        return ScriptTestRunResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the runs to those before the last one of the same script.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function replaced(Builder $query): void
    {
        $query->whereExists(
            static fn (Query\Builder $later) => $later->from('script_test_runs as later')
                ->whereColumn('later.script_id', 'script_test_runs.script_id')
                ->whereColumn('later.number', '>', 'script_test_runs.number'),
        );
    }

    /**
     * Orders the runs of all scripts by when they started, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startedLastFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Orders the runs by their number, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }
}
