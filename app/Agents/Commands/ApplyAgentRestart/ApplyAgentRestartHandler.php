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
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\ProjectService;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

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

        private ProjectService $projects,
        private AgentProjectAssignment $assignment,
        private AgentNoticeSender $notices,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * Applies an open restart once: its session follows the agent's projects, and an agent whose turn was stopped is
     * woken on the new settings; a project folder that is not ready, or an agent that cannot be woken, fails it.
     */
    public function handle(ApplyAgentRestartCommand $command): void
    {
        $agent = $this->agent->resolve();
        $restart = $agent->restarts()->findOrFail($command->restartId);

        if ($restart->stage->isOpen()) {
            $this->apply($restart);
        }
    }

    /**
     * The session follows the agent's projects and the stopped agent is woken; either failing fails the restart.
     */
    private function apply(AgentRestart $restart): void
    {
        $session = AgentSessionResolver::one($restart->session_id)->resolve();

        try {
            $this->projects->reconcile($session);
        } catch (ProjectFolderRefused $refused) {
            $restart->fail($refused->getMessage(), $this->restoreProjects($restart));

            return;
        }

        if ($restart->turn_id !== null && ! $this->wake($restart)) {
            $this->failUnwoken($restart, $session);

            return;
        }

        $restart->markApplied();
    }

    /**
     * Fails the restart of an agent that could not be woken, its session following the projects put back.
     */
    private function failUnwoken(AgentRestart $restart, AgentSession $session): void
    {
        $restored = $this->restoreProjects($restart);

        if ($restored) {
            $this->projects->reconcile($session);
        }

        $restart->fail(RestartFailure::NotWoken->sentence(), $restored);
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
