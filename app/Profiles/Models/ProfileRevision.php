<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Enums\ReaderAction;
use App\Profiles\Concerns\PreventsRevisionUpdates;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileDriverDefaults;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Data\ProfileStartPolicy;
use App\Profiles\Dtos\ProfileDefinition;
use App\Profiles\Dtos\ProfileScript;
use App\Profiles\Enums\ModelTier;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\ProfileSnapshotFactory;
use App\Profiles\Resources\ProfileRevisionResource;
use App\Profiles\Support\Casts\ProfileBaseCast;
use App\Records\Contracts\ReadableModel;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptSource;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @property string $id
 * @property string $profile_id
 * @property int $revision
 * @property ProfileDriverDefaults|null $driver_defaults
 * @property string|null $label
 * @property string|null $description
 * @property ProfileBase $base
 * @property string|null $instructions
 * @property ModelTier $preferred_tier
 * @property ProfileStartPolicy $start_policy
 * @property ProfileAuthorization $authorization
 * @property ScriptSource $script_source
 * @property CompiledScript|null $compiled_script
 * @property ReaderAction|null $message_work
 * @property string $author_type
 * @property string $author_id
 * @property CarbonImmutable $created_at
 * @property-read mixed $script
 *
 * @mixin \Eloquent
 */
final class ProfileRevision extends JournalModel implements ReadableModel
{
    use BoundedReads;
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
            'driver_defaults' => ProfileDriverDefaults::class,
            'base' => ProfileBaseCast::class,
            'preferred_tier' => ModelTier::class,
            'start_policy' => ProfileStartPolicy::class,
            'authorization' => ProfileAuthorization::class,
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
    ): self {
        $profileRevision = new self();
        $profileRevision->setRevision($profile, $definition, $author, $source, $compiled);
        $profileRevision->save();

        return $profileRevision;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileRevisionResource
    {
        return ProfileRevisionResource::from($this);
    }

    public function snapshot(ProfileKey $key): ProfileSnapshot
    {
        return ProfileSnapshotFactory::of($this, $key);
    }

    // ----------[ Accessors ]----------

    /**
     * The script this revision runs; a revision without one runs the empty script, which handles nothing.
     *
     * @return Attribute<ProfileScript, never>
     */
    protected function script(): Attribute
    {
        return Accessor::get(function () {
            if ($this->compiled_script === null) {
                return ProfileScript::empty();
            }

            return new ProfileScript($this->script_source, $this->compiled_script);
        });
    }

    // ----------[ Internals ]----------

    private function setRevision(
        Profile $profile,
        ProfileDefinition $definition,
        ActorReference $author,
        ScriptSource $source,
        CompiledScript|null $compiled,
    ): void {
        $this->profile_id = $profile->id;
        $this->revision = self::resolveNextRevision($profile);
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

    // ----------[ Queries ]----------

    /**
     * The profile's current revision; a profile without an activated revision is missing.
     *
     * @throws ProfileMissing
     */
    public static function findCurrentOf(Profile $profile): self
    {
        return self::query()
            ->ofProfile($profile)
            ->whereKey($profile->current_revision_id)
            ->firstOr(ProfileMissing::throwing()->for(ProfileKey::fromString($profile->key)));
    }

    /**
     * The profile's revision with this number.
     */
    public static function findNumbered(Profile $profile, int $revision): self
    {
        return self::query()->ofProfile($profile)->atRevision($revision)->firstOrFail();
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, ScriptSource>
     */
    public static function resolveCurrentSources(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        return self::query()->currentOfProfiles($keys)
            ->select(['profiles.key as profile_key', 'profile_revisions.script_source'])
            ->get()
            ->mapWithKeys(fn (self $revision) => [
                (string) $revision->getAttribute('profile_key') => $revision->script_source,
            ])->all();
    }

    /**
     * The revision the profile's next definition takes: one past its newest.
     */
    public static function resolveNextRevision(Profile $profile): int
    {
        return (int) self::query()->ofProfile($profile)->max('revision') + 1;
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
        $query->join('profiles', 'profiles.current_revision_id', '=', 'profile_revisions.id')
            ->whereIn('profiles.key', $keys);
    }

    /**
     * The current revision of each profile not retired, joined to its profile, in id order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function currentOfUnretiredProfiles(Builder $query): void
    {
        $query->join('profiles', 'profiles.current_revision_id', '=', 'profile_revisions.id')
            ->whereNull('profiles.retired_at')
            ->orderBy('profile_revisions.id');
    }
}
