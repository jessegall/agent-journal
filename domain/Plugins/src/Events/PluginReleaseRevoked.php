<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A release of a plugin was revoked: no project may use it any more.
 */
final readonly class PluginReleaseRevoked implements PluginEvent
{
    /**
     * @param  string  $pluginId
     * @param  string  $releaseId
     * @param  list<string>  $checkingActorIds
     */
    public function __construct(
        public string $pluginId,
        public string $releaseId,
        public array $checkingActorIds = [],
    ) {}
}
