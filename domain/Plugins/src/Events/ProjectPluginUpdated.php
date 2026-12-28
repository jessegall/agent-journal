<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A project's choice of a plugin changed: another release, a restored one, or who may update it; a new revision of its
 * grant.
 */
final readonly class ProjectPluginUpdated implements ProjectPluginChoiceEvent
{
    /**
     * @param  string  $pluginId
     * @param  string  $projectId
     * @param  string  $releaseId
     * @param  int  $grantRevision
     * @param  list<string>  $checkingActorIds
     */
    public function __construct(
        public string $pluginId,
        public string $projectId,
        public string $releaseId,
        public int $grantRevision,
        public array $checkingActorIds = [],
    ) {}
}
