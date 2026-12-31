<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SwitchPluginOn;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Jobs\UndockProposal;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\OvertakenProposals;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\WorkingFolderReader;
use Generator;

/**
 * Switches the plugin on when an owner asks and the folder it works in is the project's own.
 */
#[Handles(SwitchPluginOnCommand::class)]
final readonly class SwitchPluginOnHandler extends CommandHandler
{
    public function __construct(
        private WorkingFolderReader $workingFolders,
        private CheckLine $line,
        private OvertakenProposals $proposals,
    ) {}

    /**
     * Switches it on, and has it look for the folders of the project the first time.
     *
     * @param  SwitchPluginOnCommand  $command
     * @param  Plugin  $plugin
     * @param  PluginRelease  $release
     * @param  Actor  $actor
     * @return Generator<int, CreateJournalProcessCommand|RunPluginCheck|UndockProposal, mixed, ProjectPlugin>
     */
    public function handle(
        SwitchPluginOnCommand $command,
        Plugin $plugin,
        PluginRelease $release,
        Actor $actor,
    ): Generator {
        OwnerOnly::assert($actor);

        $workingFolder = new WorkingFolder($command->projectId, $command->checkoutId);

        $this->workingFolders->requireFolderOfProject($workingFolder);

        $choice = $plugin->switchOnFor($release, $workingFolder, $command->seenRevision);

        foreach ($this->proposals->close($choice) as $undock) {
            yield $undock;
        }

        if ($choice->needsFolderSearch()) {
            yield $this->line->stepFor($choice->searchFolders());
        }

        return $choice;
    }
}
