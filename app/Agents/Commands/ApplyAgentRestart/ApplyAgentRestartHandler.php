<?php

declare(strict_types=1);

namespace App\Agents\Commands\ApplyAgentRestart;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\AgentNotices;
use App\Agents\Data\AgentText;
use App\Agents\Enums\RestartFailure;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\ProjectService;

final readonly class ApplyAgentRestartHandler implements CommandHandler
{
    public function __construct(
        private ProjectService $projects,
        private AgentNotices $notices,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * Applies an open restart once: its session follows the agent's projects, and an agent whose turn was stopped is
     * woken on the new settings; a project folder that is not ready, or an agent that cannot be woken, fails it.
     */
    public function handle(ApplyAgentRestartCommand $command): void
    {
        $restart = AgentRestart::findLocked($command->restartId);

        if (! $restart->stage->isOpen()) {
            return;
        }

        $session = AgentSession::findById($restart->session_id);

        try {
            $this->projects->reconcile($session);
        } catch (ProjectFolderRefused $refused) {
            $restart->fail($refused->getMessage());

            return;
        }

        if ($restart->turn_id !== null && ! $this->wake($restart)) {
            $restart->fail(RestartFailure::NotWoken->sentence());

            return;
        }

        $restart->markApplied();
    }

    private function wake(AgentRestart $restart): bool
    {
        $labels = $restart->settings->map(fn (RestartSetting $setting) => $setting->label())->join(', ');
        $text = $this->texts->render(AgentText::of('core.restart.woken', ['settings' => $labels]));

        return $this->notices->notify($restart->agent_id, $text, "restart:{$restart->id}");
    }
}
