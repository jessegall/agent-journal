<?php

declare(strict_types=1);

namespace App\Agents\Commands\ApplyAgentRestart;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\AgentProjectAssignment;
use App\Agents\Contracts\AgentNoticeSender;
use App\Agents\Dtos\AgentText;
use App\Agents\Enums\RestartFailure;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\FollowAgentProjects\FollowAgentProjectsCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[AtomicChildren('The session follows the agent\'s projects as part of the restart.')]
final readonly class ApplyAgentRestartHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private AgentProjectAssignment $assignment,
        private AgentNoticeSender $notices,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * Applies an open restart once: its session follows the agent's projects, and an agent whose turn was stopped is
     * woken on the new settings; a project folder that is not ready, or an agent that cannot be woken, fails it.
     *
     * @return Generator<int, FollowAgentProjectsCommand, mixed, void>
     */
    public function handle(ApplyAgentRestartCommand $command): Generator
    {
        $restart = $this->agent->resolve()->restarts()->findOrFail($command->restartId);

        if (! $restart->stage->isOpen()) {
            return;
        }

        try {
            yield new FollowAgentProjectsCommand($restart->session_id);
        } catch (ProjectFolderRefused $refused) {
            $restart->fail($refused->getMessage(), $this->restoreProjects($restart));

            return;
        }

        if ($this->settle($restart)) {
            yield new FollowAgentProjectsCommand($restart->session_id);
        }
    }

    /**
     * Marks the restart applied, or failed when its agent could not be woken; says whether the agent's projects were
     * put back, so its session has to follow them again.
     */
    private function settle(AgentRestart $restart): bool
    {
        if ($restart->turn_id === null || $this->wake($restart)) {
            $restart->markApplied();

            return false;
        }

        $restored = $this->restoreProjects($restart);
        $restart->fail(RestartFailure::NotWoken->sentence(), $restored);

        return $restored;
    }

    private function restoreProjects(AgentRestart $restart): bool
    {
        $change = $restart->project_change;

        return $change !== null && $this->assignment->restore($restart->agent_id, $change);
    }

    private function wake(AgentRestart $restart): bool
    {
        $labels = $restart->settings->map(fn (RestartSetting $setting) => $setting->label())->join(', ');
        $text = $this->texts->render(AgentText::of('core.restart.woken', ['settings' => $labels]));

        return $this->notices->notify($restart->agent_id, $text, "restart:{$restart->id}");
    }
}
