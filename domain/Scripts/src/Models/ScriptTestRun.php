<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\ChildModel;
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
use Illuminate\Support\Carbon;
use Override;

/**
 * One test run of a script: its number, the working copy it ran and what came of each case.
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
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('script_test_runs')]
final class ScriptTestRun extends ChildModel
{
    use BelongsToOneActor;
    use ScriptTestRunRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'results' => DataCollection::asCast(ScriptTestResultData::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new test run of the script's working copy, numbered one past its last.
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
