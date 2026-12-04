<?php

declare(strict_types=1);

namespace App\Scripts\Models;

use App\Access\Data\AccessPolicy;
use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Models\ProfileDraft;
use App\Records\Contracts\ReadableModel;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Data\ScriptTestResult;
use App\Scripts\Data\ScriptTestFrame;
use App\Scripts\Events\ScriptTestProgressed;
use App\Scripts\Events\ScriptTestQueued;
use App\Scripts\Resources\ScriptTestRunResource;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $profile_key
 * @property int $profile_revision
 * @property int $working_version
 * @property ScriptSource $script_source
 * @property CompiledScript $compiled
 * @property ProfileAuthorization $authorization
 * @property AccessPolicy $access
 * @property ScriptScenario $scenario
 * @property string $catalogue_digest
 * @property string $author_type
 * @property string $author_id
 * @property bool $cancelled
 * @property ScriptTestFrame $frame
 * @property-read Collection<int, ScriptTestStep> $steps
 */
final class ScriptTestRun extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    protected function casts(): array
    {
        return [
            'profile_revision' => 'integer',
            'working_version' => 'integer',
            'script_source' => ScriptSource::class,
            'compiled' => CompiledScript::class,
            'authorization' => ProfileAuthorization::class,
            'access' => AccessPolicy::class,
            'scenario' => ScriptScenario::class,
            'cancelled' => 'boolean',
            'frame' => ScriptTestFrame::class,
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(
        ProfileDraft $draft,
        ProfileSnapshot $profile,
        CompiledScript $compiled,
        ScriptScenario $scenario,
        ActorReference $author,
        string $catalogueDigest,
    ): self {
        $run = new self();
        $run->profile_key = $profile->key->key;
        $run->profile_revision = $profile->revision;
        $run->working_version = $draft->working_version;
        $run->script_source = $draft->workingSource();
        $run->compiled = $compiled;
        $run->authorization = $profile->authorization;
        $run->access = $profile->start->access;
        $run->scenario = $scenario;
        $run->catalogue_digest = $catalogueDigest;
        $run->author_type = $author->type;
        $run->author_id = $author->id;
        $run->cancelled = false;
        $run->frame = ScriptTestFrame::begin();
        $run->saveAndAssert();
        $run->raise(new ScriptTestQueued($run->id));
        $run->setRelation('steps', new Collection());

        return $run;
    }

    // ----------[ Mutations ]----------

    /** Saves the completed step and advances the run cursor together. */
    public function advance(ScriptTestResult $result): void
    {
        ScriptTestStep::create($this, $result);
        $this->frame = $this->frame->after($result);
        $this->saveAndAssert();
        $this->raise(new ScriptTestProgressed($this->id));
    }

    /** Cancels a run with work remaining. */
    public function cancel(): void
    {
        if ($this->cancelled || $this->frame->nextOrdinal > count($this->scenario->steps)) {
            return;
        }

        $this->cancelled = true;
        $this->saveAndAssert();
        $this->raise(new ScriptTestProgressed($this->id));
    }

    // ----------[ Transformers ]----------

    public function asResource(): ScriptTestRunResource
    {
        $this->loadMissing('steps');

        return ScriptTestRunResource::from($this);
    }

    // ----------[ Queries ]----------

    /** @return list<ScriptTestRunResource> */
    public static function findRecentOf(ProfileKey $profile, int $limit): array
    {
        $runs = self::query()->with('steps')->ofProfile($profile)->newestFirst()->limit($limit)->get();

        return array_values($runs->map(fn (self $run) => $run->asResource())->all());
    }

    /**
     * @return HasMany<ScriptTestStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ScriptTestStep::class, 'run_id')->orderBy('ordinal');
    }

    // ----------[ Scopes ]----------

    /** @param Builder<self> $query */
    #[Scope]
    protected function ofProfile(Builder $query, ProfileKey $profile): void
    {
        $query->where('profile_key', $profile->key);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('id');
    }
}
