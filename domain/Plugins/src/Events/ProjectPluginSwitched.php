<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use Domain\Plugins\Enums\ProjectPluginState;

/**
 * A plugin was switched on or off for a project, a new revision of its grant.
 */
final readonly class ProjectPluginSwitched implements ProjectPluginChoiceEvent
{
    /**
     * @param  string  $pluginId
     * @param  string  $projectId
     * @param  ProjectPluginState  $state
     * @param  int  $grantRevision
     * @param  list<string>  $checkingActorIds
     */
    public function __construct(
        public string $pluginId,
        public string $projectId,
        public ProjectPluginState $state,
        public int $grantRevision,
        public array $checkingActorIds = [],
    ) {}
}
