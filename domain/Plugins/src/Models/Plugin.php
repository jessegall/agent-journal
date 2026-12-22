<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Domains\RootModel;
use Domain\Plugins\Enums\PluginStatus;
use Domain\Plugins\Models\Concerns\Api\PluginRelationApi;
use Domain\Plugins\Resources\PluginResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * A plugin the journal knows: its stable key, where it comes from and who installed it. Its releases and the projects
 * it is switched on for are read through it.
 */
#[Table('plugins')]
final class Plugin extends RootModel
{
    use BelongsToOneActor;
    use PluginRelationApi;

    protected $attributes = ['status' => PluginStatus::Installed];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => PluginStatus::class,
        ];
    }

    // ----------[ Relations ]----------

    /**
     * The exact releases of the plugin.
     *
     * @return HasMany<PluginRelease, $this>
     */
    public function releases(): HasMany
    {
        return $this->hasMany(PluginRelease::class, 'plugin_id');
    }

    /**
     * The projects the plugin is chosen for.
     *
     * @return HasMany<ProjectPlugin, $this>
     */
    public function projectPlugins(): HasMany
    {
        return $this->hasMany(ProjectPlugin::class, 'plugin_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginResource
    {
        return PluginResource::from($this);
    }
}
