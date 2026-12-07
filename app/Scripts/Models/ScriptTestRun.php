<?php

declare(strict_types=1);

namespace App\Scripts\Models;

use App\Access\Data\AccessPolicy;
use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Data\ScriptTestFrame;
use App\Scripts\Data\ScriptTestResult;
use App\Scripts\Events\ScriptTestProgressed;
use App\Scripts\Events\ScriptTestQueued;
use App\Scripts\Models\Concerns\Api\ScriptTestRunRelationApi;
use App\Scripts\Resources\ScriptTestRunResource;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * @property string $id
 * @property ProfileKey $profile_key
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
final class ScriptTestRun extends JournalModel implements RootModel
{
    use Linkable;
    use ScriptTestRunRelationApi;

    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.ProfileKey::class,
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
        ScriptSource $source,
    ): self {
        $run = new self();
        $run->prepare($draft, $profile, $compiled, $scenario, $author, $catalogueDigest, $source);
        $run->saveAndAssert();
        $run->raise(new ScriptTestQueued($run->id));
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
        $this->raise(new ScriptTestProgressed($this->id));
    }

    /**
     * Cancels a run with work remaining.
     */
    public function cancel(): void
    {
        if ($this->cancelled || $this->frame->nextOrdinal > count($this->scenario->steps)) {
            return;
        }

        $this->cancelled = true;
        $this->saveAndAssert();
        $this->raise(new ScriptTestProgressed($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the profile revision the run tests was retired.
     */
    public function isOnRetiredProfile(): bool
    {
        return $this->profile->isRevisionRetired($this->profile_revision);
    }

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
        $this->loadMissing('steps');

        return ScriptTestRunResource::from($this);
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
    public function authorEditorBinding(): HasOne
    {
        return $this->hasOne(ScriptEditorBinding::class, 'agent_id', 'author_id')->current();
    }

    // ----------[ Internals ]----------

    private function isForRunProfile(ScriptEditorBinding $binding): bool
    {
        return $binding->profile_key->equals($this->profile_key);
    }

    private function prepare(
        ProfileDraft $draft,
        ProfileSnapshot $profile,
        CompiledScript $compiled,
        ScriptScenario $scenario,
        ActorReference $author,
        string $catalogueDigest,
        ScriptSource $source,
    ): void {
        $this->profile_key = $profile->key;
        $this->profile_revision = $profile->revision;
        $this->working_version = $draft->working_version;
        $this->script_source = $source;
        $this->compiled = $compiled;
        $this->authorization = $profile->authorization;
        $this->access = $profile->start->access;
        $this->scenario = $scenario;
        $this->catalogue_digest = $catalogueDigest;
        $this->author_type = $author->type;
        $this->author_id = $author->id;
        $this->cancelled = false;
        $this->frame = ScriptTestFrame::begin();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProfile(Builder $query, ProfileKey $profile): void
    {
        $query->where('profile_key', $profile->key);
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
     * The profile the record runs a revision of.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_key', 'key');
    }
}
