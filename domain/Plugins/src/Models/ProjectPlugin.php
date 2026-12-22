<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Events\ProjectPluginSwitched;
use Domain\Plugins\Exceptions\PluginRefused;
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

    // ----------[ Constructors ]----------

    /**
     * A new choice of the plugin for the project, off, not saved until it is switched.
     */
    public static function chosenFor(Plugin $plugin, string $projectId): self
    {
        $choice = new self();

        $choice->plugin_id = $plugin->id;
        $choice->project_id = $projectId;
        $choice->settings = [];

        return $choice;
    }

    // ----------[ Mutations ]----------

    /**
     * Switches it on with the release in the checkout, a new revision of the grant.
     */
    public function switchOn(PluginRelease $release, string $checkoutId, int $seenRevision): void
    {
        $this->assertRevision($seenRevision);

        $this->release_id = $release->id;
        $this->checkout_id = $checkoutId;
        $this->state = ProjectPluginState::On;
        $this->grant_revision = $seenRevision + 1;

        $this->save();

        $this->raise(
            new ProjectPluginSwitched($this->plugin_id, $this->project_id, $this->state, $this->grant_revision),
        );
    }

    /**
     * Switches it off, a new revision of the grant.
     */
    public function switchOff(int $seenRevision): void
    {
        $this->assertRevision($seenRevision);

        $this->state = ProjectPluginState::Off;
        $this->grant_revision = $seenRevision + 1;

        $this->save();

        $this->raise(
            new ProjectPluginSwitched($this->plugin_id, $this->project_id, $this->state, $this->grant_revision),
        );
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a switch made on another revision of the grant than the project's now.
     */
    private function assertRevision(int $seenRevision): void
    {
        if ($this->grant_revision !== $seenRevision) {
            throw PluginRefused::grantMoved($this->grant_revision);
        }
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
