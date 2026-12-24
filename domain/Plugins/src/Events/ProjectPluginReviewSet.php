<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * An owner of the journal set whether an agent may review the checks of a project's plugin, or on what.
 */
final readonly class ProjectPluginReviewSet implements PluginEvent
{
    public function __construct(public string $pluginId, public string $projectId, public bool $isAllowed) {}
}
