<?php

declare(strict_types=1);

namespace App\Agents\Commands\ApplyAgentRestart;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\AgentProjectAssignment;
use App\Agents\Commands\NotifyAgent\NotifyAgentCommand;
use App\Agents\Dtos\AgentText;
use App\Agents\Enums\RestartFailure;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\FollowAgentProjects\FollowAgentProjectsCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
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
        private AgentTextRenderer $texts,

    ) {}

    /**
     * Applies an open restart once: its session follows the agent's projects, and an agent whose turn was stopped is
     * woken on the new settings; a project folder that is not ready, or an agent that cannot be woken, fails it.
     *
     * @return Generator<int, FollowAgentProjectsCommand|NotifyAgentCommand, mixed, void>
     */
    public function handle(ApplyAgentRestartCommand $command): Generator
    {
        $restart = $this->agent->resolve()->getAgentRestart($command->restartId);

        if (! $restart->stage->isOpen()) {
            return;
        }

        try {
            yield new FollowAgentProjectsCommand($restart->session_id);
        } catch (ProjectFolderRefused $refused) {
            $restart->fail($refused->getMessage(), $this->restoreProjects($restart));

            return;
        }

        $notice = $this->wakeNotice($restart);
        $isWoken = $restart->turn_id === null || (yield from Child::result($notice));

        if ($this->settle($restart, $isWoken)) {
            yield new FollowAgentProjectsCommand($restart->session_id);
        }
    }

    /**
     * Marks the restart applied, or failed when its agent could not be woken; says whether the agent's projects were
     * put back, so its session has to follow them again.
     */
    private function settle(AgentRestart $restart, bool $isWoken): bool
    {
        if ($isWoken) {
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

    /**
     * The notice that wakes the agent on its new settings.
     */
    private function wakeNotice(AgentRestart $restart): NotifyAgentCommand
    {
        $labels = $restart->settings->map(fn (RestartSetting $setting) => $setting->label())->join(', ');
        $text = $this->texts->render(AgentText::of('core.restart.woken', ['settings' => $labels]));

        return new NotifyAgentCommand($restart->agent_id, "restart:{$restart->id}", $text);
    }
}
