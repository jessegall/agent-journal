<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A plugin is gone. It goes to every page, as the event does not name the projects that chose the plugin.
 */
interface PluginRemovalEvent extends PluginEvent {}
