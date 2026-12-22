<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Concerns\Api\ProjectPluginRelationApi;
use Domain\Plugins\Resources\ProjectPluginResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * A plugin chosen for one project: the checkout it works in, the release, whether it is on, the revision of its grant
 * and its settings. Reading the release gives no say over it.
 */
#[Table('project_plugins')]
final class ProjectPlugin extends ChildModel
{
    use ProjectPluginRelationApi;

    protected $attributes = ['state' => ProjectPluginState::Off, 'grant_revision' => 0];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'state' => ProjectPluginState::class,
            'grant_revision' => 'integer',
            'settings' => 'array',
        ];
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

    /**
     * The release chosen for the project, of the same plugin.
     *
     * @return BelongsTo<PluginRelease, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(PluginRelease::class, 'release_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectPluginResource
    {
        return ProjectPluginResource::from($this);
    }
}
