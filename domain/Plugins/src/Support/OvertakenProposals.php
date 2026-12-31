<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Jobs\UndockProposal;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Closes the waiting proposals that a project's version of a plugin has made pointless.
 */
final readonly class OvertakenProposals
{
    /**
     * Closes those of the choice's project and plugin, and gives what takes their cards out of the docks.
     *
     * @param  ProjectPlugin  $choice
     * @return list<UndockProposal>
     */
    public function close(ProjectPlugin $choice): array
    {
        $proposals = PluginProposal::query()
            ->waiting()
            ->forPluginIn($choice->plugin_id, $choice->project_id)
            ->with('release.root')
            ->cursor();

        $jobs = [];

        foreach ($proposals as $proposal) {
            if ($proposal->closeWhenOvertaken()) {
                $jobs[] = new UndockProposal($proposal->id);
            }
        }

        return $jobs;
    }
}
