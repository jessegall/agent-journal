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
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentRestart::class, [
    new IdScope(new EntryValue('command.restartId')),
])]

#[Scoped(Agent::class, [
    new IdScope(new EntryValue('found.agent_id')),
])]

#[Scoped(AgentSession::class, [
    new IdScope(new EntryValue('restart.session_id')),
])]

// ----------[ Class ]----------

final readonly class ApplyAgentRestartHandler implements CommandHandler
{
    /**
     * @param  AgentRestartResolver<AgentRestart>  $found
     * @param  AgentResolver<Agent>  $agent
     * @param  AgentRestartResolver<AgentRestart>  $restart
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentRestartResolver $found,

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentResolver $agent,

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentRestartResolver $restart,

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentSessionResolver $session,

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
        $this->agent->resolve();
        $restart = $this->restart->resolve();

        if (! $restart->stage->isOpen()) {
            return;
        }

        $session = $this->session->resolve();

        try {
            $this->projects->reconcile($session);
        } catch (ProjectFolderRefused $refused) {
            $restart->fail($refused->getMessage(), $this->restoreProjects($restart));

            return;
        }

        if ($restart->turn_id !== null && ! $this->wake($restart)) {
            $restored = $this->restoreProjects($restart);

            if ($restored) {
                $this->projects->reconcile($session);
            }

            $restart->fail(RestartFailure::NotWoken->sentence(), $restored);

            return;
        }

        $restart->markApplied();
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
