<?php

declare(strict_types=1);

namespace Domain\Sequences\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectOrGlobalMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Data\SequenceStepScriptPair;
use Domain\Sequences\Events\SequenceChanged;
use Domain\Sequences\Events\SequenceDefined;
use Domain\Sequences\Models\Concerns\Api\SequenceRelationApi;
use Domain\Sequences\Policies\SequencePolicy;
use Domain\Sequences\Resources\SequenceResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\DataCollection;

/**
 * @property string $id
 * @property string|null $project_id
 * @property string $name
 * @property string $summary
 * @property DataCollection<int, SequenceStepData> $steps
 * @property int $version
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property DataCollection<int, SequenceStepScriptPair> $step_scripts
 * @property-read Project|null $project
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, SequenceRun> $runs
 * @property-read int|null $runs_count
 *
 * @mixin \Eloquent
 */
#[UsePolicy(SequencePolicy::class)]
final class Sequence extends JournalModel implements ProjectOwned, RootModel
{
    use Linkable;
    use ProjectOrGlobalMembership;
    use SequenceRelationApi;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 1,
        'summary' => '',
        'step_scripts' => '[]',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'steps' => DataCollection::class.':'.SequenceStepData::class,
            'step_scripts' => DataCollection::class.':'.SequenceStepScriptPair::class,
            'version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new sequence of these steps, of one project or Global.
     *
     * @param  list<SequenceStepData>  $steps
     * @param  list<SequenceStepScriptPair>  $scripts
     */
    public static function create(
        string $name,
        string $summary,
        array $steps,
        ProjectOwner $owner,
        array $scripts,
    ): self {
        $sequence = new self();
        $sequence->assignOwner($owner);
        $sequence->name = $name;
        $sequence->summary = $summary;
        $sequence->setSteps($steps, $scripts);
        $sequence->saveAndAssert();
        $sequence->raise(new SequenceDefined($sequence->id));

        return $sequence;
    }

    // ----------[ Mutations ]----------

    /**
     * Replaces the name, summary and steps, one version on; the runs already started keep their own steps.
     *
     * @param  list<SequenceStepData>  $steps
     * @param  list<SequenceStepScriptPair>  $scripts
     */
    public function change(string $name, string $summary, array $steps, array $scripts): void
    {
        $this->name = $name;
        $this->summary = $summary;
        $this->setSteps($steps, $scripts);
        $this->version++;
        $this->saveAndAssert();
        $this->raise(new SequenceChanged($this->id));
    }

    /**
     * @param  list<SequenceStepData>  $steps
     * @param  list<SequenceStepScriptPair>  $scripts
     */
    private function setSteps(array $steps, array $scripts): void
    {
        $this->steps = SequenceStepData::collect($steps, DataCollection::class);
        $this->step_scripts = SequenceStepScriptPair::collect($scripts, DataCollection::class);
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SequenceResource
    {
        return SequenceResource::from($this);
    }

    /**
     * @return list<SequenceStepData>
     */
    public function stepList(): array
    {
        return $this->steps->items();
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<SequenceRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(SequenceRun::class);
    }

    // ----------[ Scopes ]----------

    /**
     * The rows of the given name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withName(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }

    /**
     * The rows by created at descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestCreatedFirst(Builder $query): void
    {
        $query->orderByDesc('created_at');
    }
}
