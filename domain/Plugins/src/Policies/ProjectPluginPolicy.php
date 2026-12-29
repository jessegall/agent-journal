<?php

declare(strict_types=1);

namespace Domain\Plugins\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginUpdateAccess;

/**
 * A plugin on a project is read and set by the owners of the journal, and by the owner of the project once allowed.
 */
#[DecidesForUsers]
final class ProjectPluginPolicy
{
    public function __construct(private PluginUpdateAccess $access) {}

    /**
     * Whether the actor may read how the plugin stands on the project.
     */
    public function view(Actor $actor, ProjectPlugin $choice): bool
    {
        return $this->access->mayManage($actor, $choice);
    }

    /**
     * Whether the actor may change the plugin's settings for the project or move it to another release.
     */
    public function update(Actor $actor, ProjectPlugin $choice): bool
    {
        return $this->access->mayManage($actor, $choice);
    }
}
