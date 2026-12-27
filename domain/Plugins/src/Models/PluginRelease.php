<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\PluginReleaseStatus;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Events\PluginReleaseApproved;
use Domain\Plugins\Events\PluginReleaseRemoved;
use Domain\Plugins\Events\PluginReleaseRevoked;
use Domain\Plugins\Events\PluginReleaseStaged;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Concerns\Api\PluginReleaseRelationApi;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\States\PluginCheckState;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Override;

/**
 * One exact release of a plugin, pinned by its digest, with the capabilities the journal owner approved. It never
 * changes once it is there.
 *
 * @property string $id
 * @property string $plugin_id
 * @property string $version
 * @property ClearableOption<string> $commit
 * @property int $manifest_version
 * @property int $protocol_version
 * @property string $digest
 * @property array<string, mixed> $manifest
 * @property list<string> $capabilities
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property PluginSourceType $source_type
 * @property string $source_location
 * @property ClearableOption<string> $source_revision
 * @property-read Plugin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forVersion(string $version)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> retired()
 *
 * @mixin \Eloquent
 */
#[Table('plugin_releases')]
final class PluginRelease extends ChildModel
{
    use PluginReleaseRelationApi;

    /**
     * @column manifest array<string, mixed>
     * @column capabilities list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'manifest' => 'array',
            'capabilities' => 'array',
            'commit' => ClearableOption::class,
            'source_type' => PluginSourceType::class,
            'source_revision' => ClearableOption::class,
            'approved_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The release of the plugin for the exact copy of the package staged from the source, not approved yet.
     */
    public static function stagedFor(
        Plugin $plugin,
        StagePluginReleaseData $source,
        PluginManifest $manifest,
        string $digest,
    ): self {
        $release = new self();

        $release->plugin_id = $plugin->id;
        $release->source_type = $source->source;
        $release->source_location = $source->location;
        $release->source_revision = $source->revision;
        $release->commit = $source->commit;
        $release->version = $manifest->version;
        $release->manifest_version = $manifest->manifestVersion;
        $release->protocol_version = $manifest->protocolVersion;
        $release->digest = $digest;
        $release->manifest = $manifest->fields;
        $release->capabilities = $manifest->permissions;

        $release->save();

        $release->raise(new PluginReleaseStaged($plugin->id, $release->id));

        return $release;
    }

    // ----------[ Mutations ]----------

    /**
     * Approves this exact copy: only with the digest the owner reviewed, and only once.
     */
    public function approve(string $reviewedDigest): void
    {
        $this->assertUndecided();
        $this->assertDigest($reviewedDigest);

        $this->approved_at = CarbonImmutable::now();

        $this->save();

        $this->raise(new PluginReleaseApproved($this->plugin_id, $this->id));
    }

    /**
     * Revokes the release for good: it can no longer be switched on, nor approved again.
     */
    public function revoke(): void
    {
        $this->approved_at = null;
        $this->revoked_at = CarbonImmutable::now();

        $this->save();

        $values = [['pluginId' => $this->plugin_id]];
        $checkingActorIds = app(KnownFrameReader::class)->holdersMatching(PluginCheckState::class, $values);

        $this->raise(new PluginReleaseRevoked($this->plugin_id, $this->id, $checkingActorIds));
    }

    /**
     * Removes the release; refused once an owner decided about it.
     */
    public function remove(): void
    {
        $this->assertUndecided();

        $this->delete();

        $this->raise(new PluginReleaseRemoved($this->plugin_id, $this->id));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plugin, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the owner approved the release and has not revoked it.
     */
    public function isUsable(): bool
    {
        return $this->approved_at !== null && $this->revoked_at === null;
    }

    /**
     * Whether the release waits for the owner's approval.
     */
    public function isStaged(): bool
    {
        return $this->approved_at === null && $this->revoked_at === null;
    }

    // ----------[ Getters ]----------

    /**
     * The name of its plugin, as this release gives it.
     */
    public function pluginName(): string
    {
        return PluginManifest::nameIn($this->manifest);
    }

    /**
     * The digest of the copy while it may be used; none before the owner approved it and after they revoked it.
     *
     * @return Option<string>
     */
    public function usableDigest(): Option
    {
        return Option::when($this->isUsable(), $this->digest);
    }

    /**
     * Where the release stands.
     */
    public function status(): PluginReleaseStatus
    {
        return match (true) {
            $this->isStaged() => PluginReleaseStatus::Staged,
            $this->isUsable() => PluginReleaseStatus::Approved,
            default => PluginReleaseStatus::Revoked,
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginReleaseResource
    {
        return PluginReleaseResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Asserts that the digest the owner reviewed is that of this copy.
     */
    public function assertDigest(string $reviewedDigest): void
    {
        if (! hash_equals($this->digest, $reviewedDigest)) {
            throw PluginRefused::digestChanged($this->version);
        }
    }

    /**
     * Asserts that the owner may switch on this copy: it is approved and not revoked.
     */
    public function assertApproved(): void
    {
        if (! $this->isUsable()) {
            throw PluginRefused::notApproved($this->version);
        }
    }

    /**
     * Asserts that this copy may run and has the check.
     */
    public function assertDeclares(string $key): void
    {
        $keys = PluginManifest::of($this->manifest)->checkIds();

        if (! $this->isUsable() || ! in_array($key, $keys, true)) {
            throw PluginRefused::invalidCheck();
        }
    }

    /**
     * Asserts that this copy declares and accepts each of the settings.
     *
     * @param  array<string, mixed>  $settings
     */
    public function assertAccepts(array $settings): void
    {
        $misfits = PluginManifest::of($this->manifest)->misfitsOf($settings);

        if ($misfits !== []) {
            throw PluginRefused::incompatible($misfits);
        }
    }

    /**
     * Asserts that nobody approved or revoked this copy yet.
     */
    private function assertUndecided(): void
    {
        if ($this->approved_at !== null || $this->revoked_at !== null) {
            throw PluginRefused::alreadyApproved($this->version);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the revoked releases no project uses or can restore, whose files nothing needs any more.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function retired(Builder $query): void
    {
        $query->whereNotNull('revoked_at')
            ->whereNotExists(static fn (QueryBuilder $choices): QueryBuilder => $choices->from('project_plugins')
                ->whereColumn('project_plugins.release_id', 'plugin_releases.id'))
            ->whereNotExists(static fn (QueryBuilder $choices): QueryBuilder => $choices->from('project_plugins')
                ->whereColumn('project_plugins.previous_release_id', 'plugin_releases.id'));
    }

    /**
     * Keeps the release of the version.
     *
     * @param  Builder<self>  $query
     * @param  string  $version
     */
    #[Scope]
    protected function forVersion(Builder $query, string $version): void
    {
        $query->where('version', $version);
    }
}
