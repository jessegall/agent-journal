<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Access\Data\SessionAuthorization;
use App\Actors\ActorReference;
use App\Agents\Enums\ModelTier;
use App\Mcp\Concerns\Linkable;
use App\Messages\Enums\ReaderAction;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Data\ProfileDriverDefaultSet;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Data\ProfileStartPolicy;
use App\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Domain\Profiles\Concerns\PreventsRevisionUpdates;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Profiles\Resources\ProfileRevisionResource;
use Domain\Profiles\Support\Casts\ProfileBaseCast;
use Domain\Profiles\Support\ProfileSnapshotFactory;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\CompiledSource;
use Domain\Scripts\Data\ScriptSource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $profile_id
 * @property int $revision
 * @property ProfileBase $base
 * @property string|null $instructions
 * @property ModelTier $preferred_tier
 * @property ProfileStartPolicy $start_policy
 * @property SessionAuthorization $authorization
 * @property ScriptSource $script_source
 * @property CompiledScript|null $compiled_script
 * @property ReaderAction|null $message_work
 * @property string $author_type
 * @property string $author_id
 * @property CarbonImmutable $created_at
 * @property ProfileDriverDefaultSet|null $driver_defaults
 * @property string|null $label
 * @property string|null $description
 * @property-read Profile $profile
 * @property-read RecordMetadata $record_metadata
 * @property-read CompiledSource $script
 *
 * @mixin \Eloquent
 */
final class ProfileRevision extends JournalModel
{
    use Linkable;
    use PreventsRevisionUpdates;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'driver_defaults' => ProfileDriverDefaultSet::class,
            'base' => ProfileBaseCast::class,
            'preferred_tier' => ModelTier::class,
            'start_policy' => ProfileStartPolicy::class,
            'authorization' => SessionAuthorization::class,
            'script_source' => ScriptSource::class,
            'compiled_script' => CompiledScript::class,
            'message_work' => ReaderAction::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Appends the definition as the profile's next revision, numbered after every earlier one; the caller holds the
     * profile's lock, so two revisions never take one number.
     */
    public static function create(
        Profile $profile,
        ProfileDefinition $definition,
        ActorReference $author,
        ScriptSource $source,
        CompiledScript|null $compiled,
        int $revision,
    ): self {
        $profileRevision = new self();
        $profileRevision->setRevision($profile, $definition, $author, $source, $compiled, $revision);
        $profileRevision->save();

        return $profileRevision;
    }

    public function driverDefaults(): ProfileDriverDefaultSet
    {
        if ($this->driver_defaults === null) {
            return new ProfileDriverDefaultSet();
        }

        return $this->driver_defaults;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileRevisionResource
    {
        return ProfileRevisionResource::from($this);
    }

    public function snapshot(StartProfileKey $key): ProfileSnapshot
    {
        return ProfileSnapshotFactory::of($this, $key);
    }

    // ----------[ Accessors ]----------

    /**
     * The script this revision runs; a revision without one runs the empty script, which handles nothing.
     *
     * @return Attribute<CompiledSource, never>
     */
    protected function script(): Attribute
    {
        return Accessor::get(function () {
            if ($this->compiled_script === null) {
                return CompiledSource::empty();
            }

            return new CompiledSource($this->script_source, $this->compiled_script);
        });
    }

    // ----------[ Internals ]----------

    private function setRevision(
        Profile $profile,
        ProfileDefinition $definition,
        ActorReference $author,
        ScriptSource $source,
        CompiledScript|null $compiled,
        int $revision,
    ): void {
        $this->profile_id = $profile->id;
        $this->revision = $revision;
        $this->base = $definition->base;
        $this->driver_defaults = $definition->driverDefaults;
        $this->label = $definition->label;
        $this->description = $definition->description;
        $this->instructions = $definition->instructions;
        $this->preferred_tier = $definition->preferredTier;
        $this->start_policy = $definition->start;
        $this->authorization = $definition->authorization;
        $this->script_source = $source;
        $this->compiled_script = $compiled;
        $this->author_type = $author->type;
        $this->author_id = $author->id;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProfile(Builder $query, Profile $profile): void
    {
        $query->where('profile_id', $profile->id);
    }

    /**
     * The revision of that number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atRevision(Builder $query, int $revision): void
    {
        $query->where('revision', $revision);
    }

    /**
     * The current revision of each profile of those keys, joined to its profile.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function currentOfProfiles(Builder $query, array $keys): void
    {
        $profiles = Profile::query()->currentRevisionsOf($keys);
        $query->joinSub($profiles, 'profiles', 'profiles.current_revision_id', '=', 'profile_revisions.id');
    }

    /**
     * The profile the record belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id');
    }
}
