<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\PressDashboardButton;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Domain\Plugins\Dashboards\DashboardButton;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunDashboardTool;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\CheckStarter;
use Generator;

/**
 * Runs the tool of the button: as a check of the project, or at once in a container of its own.
 */
#[Handles(PressDashboardButtonCommand::class)]
final readonly class PressDashboardButtonHandler extends CommandHandler
{
    public function __construct(private CheckStarter $starter, private CheckLine $line) {}

    /**
     * Presses the button; refused for a button or a tool that is there no more, and while another tool runs.
     *
     * @param  PressDashboardButtonCommand  $command
     * @param  ProjectPlugin  $projectPlugin
     * @param  Actor  $actor
     * @return Generator<int, CreateJournalProcessCommand|RunPluginCheck|RunDashboardTool>
     */
    public function handle(
        PressDashboardButtonCommand $command,
        ProjectPlugin $projectPlugin,
        Actor $actor,
    ): Generator {
        $dashboard = Option::fromValue($projectPlugin->dashboard)->getOrThrow(PluginRefused::buttonGone());
        $button = $dashboard->buttonWith($command->button)->getOrThrow(PluginRefused::buttonGone());
        $tool = $projectPlugin->toolWith($button->tool)->getOrThrow(PluginRefused::buttonGone());

        if ($tool->runs->is(PluginToolRun::Process)) {
            yield $this->startCheck($projectPlugin, $dashboard, $button, $tool, $actor);

            return;
        }

        $pressed = $dashboard->press($actor, $button);

        yield new RunDashboardTool($command->pluginId, $dashboard->id, $pressed->id, $button->tool, $button->fields);
    }

    /**
     * Starts the check the tool stands for, on what the fields of the button say.
     */
    private function startCheck(
        ProjectPlugin $choice,
        PluginDashboard $dashboard,
        DashboardButton $button,
        PluginToolDescription $tool,
        Actor $actor,
    ): CreateJournalProcessCommand|RunPluginCheck {
        $reach = $tool->reachOf($button->fields);
        $run = $this->starter->start($choice->plugin_id, $choice->project_id, $actor, $reach);

        $dashboard->press($actor, $button, new Some($run));

        return $this->line->stepFor($run);
    }
}
