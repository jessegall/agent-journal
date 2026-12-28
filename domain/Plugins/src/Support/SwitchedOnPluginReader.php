<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the plugins that are on in any project, for what the journal shows of them outside a project.
 */
final readonly class SwitchedOnPluginReader
{
    /**
     * Each plugin once, as the project that switched it on last has it.
     *
     * @return Collection<int, ProjectPlugin>
     */
    public function plugins(): Collection
    {
        return ProjectPlugin::queryUnder(Plugin::query())
            ->switchedOn()
            ->distinct('plugin_id')
            ->orderBy('plugin_id')
            ->latest('updated_at')
            ->with(['release', 'root'])
            ->get();
    }
}
