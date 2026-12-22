<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use Carbon\CarbonImmutable;
use Domain\Plugins\Events\PluginReleaseRevoked;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Concerns\Api\PluginReleaseRelationApi;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Support\PluginPackage;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * One exact release of a plugin, pinned by its digest, with the capabilities the journal owner approved. It never
 * changes once it is there.
 */
#[Table('plugin_releases')]
final class PluginRelease extends ChildModel
{
    use PluginReleaseRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'manifest' => 'array',
            'capabilities' => 'array',
            'approved_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The release of the plugin for the exact copy of the package, not approved yet.
     */
    public static function stagedFor(Plugin $plugin, PluginPackage $package, string $digest): self
    {
        $release = new self();

        $release->plugin_id = $plugin->id;
        $release->version = $package->version();
        $release->manifest_version = $package->manifestVersion();
        $release->protocol_version = $package->protocolVersion();
        $release->digest = $digest;
        $release->manifest = $package->manifest;
        $release->capabilities = $package->permissions;

        $release->save();

        return $release;
    }

    // ----------[ Mutations ]----------

    /**
     * Approves this exact copy: only with the digest the owner reviewed, and only once.
     */
    public function approve(string $reviewedDigest): void
    {
        if ($this->approved_at !== null || $this->revoked_at !== null) {
            throw PluginRefused::alreadyApproved($this->version);
        }

        if (! hash_equals($this->digest, $reviewedDigest)) {
            throw PluginRefused::digestChanged($this->version);
        }

        $this->approved_at = CarbonImmutable::now();

        $this->save();
    }

    /**
     * Revokes the release for good: it can no longer be switched on, nor approved again.
     */
    public function revoke(): void
    {
        $this->approved_at = null;
        $this->revoked_at = CarbonImmutable::now();

        $this->save();

        $this->raise(new PluginReleaseRevoked($this->plugin_id, $this->id));
    }

    // ----------[ Relations ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginReleaseResource
    {
        return PluginReleaseResource::from($this);
    }
}
