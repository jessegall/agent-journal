<?php

declare(strict_types=1);

namespace App\Setups;

use App\Http\Pages\Setups\AccountsPage;
use App\Http\Pages\Setups\ConnectPage;
use App\Http\Pages\Setups\LocalCommandPage;
use App\Http\Pages\Setups\MachineFolderPage;
use App\Http\Pages\Setups\ProjectsConnectedPage;
use App\Http\Pages\Setups\ReadyPage;
use App\Http\Pages\Setups\RepositoryPage;
use App\Http\Pages\Setups\WelcomePage;
use App\Installation\Contracts\AppContext;
use App\Setups\Commands\ChooseSetupFolder\ChooseSetupFolderCommand;
use App\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;
use App\Setups\Commands\ConfirmSetupFolder\ConfirmSetupFolderCommand;
use App\Setups\Dtos\Support\Setup;
use App\Setups\Dtos\Support\SetupStep;

/**
 * The setup a new journal opens with: a welcome, then the way into the journal.
 */
final readonly class WelcomeSetup
{
    public const string KEY = 'journal.welcome';

    private const string TITLE = 'Journal setup';

    public function __construct(private AppContext $context) {}

    public function declare(): Setup
    {
        if ($this->context->isHosted()) {
            return $this->hosted();
        }

        return new Setup(self::KEY, self::TITLE, [
            SetupStep::page('welcome', WelcomePage::class, ['continue' => 'connect']),
            SetupStep::page('connect', ConnectPage::class, ['repository' => 'repository', 'folder' => 'machine-folder'])
                ->atStage(1),
            SetupStep::waiting(
                'machine-folder',
                MachineFolderPage::class,
                ['back' => 'connect', 'cli' => 'local-command'],
                [ChooseSetupFolderCommand::CHOSEN => 'projects-connected'],
            )->atStage(2),
            $this->localCommandStep(),
            $this->repositoryStep(),
            ...$this->connectedSteps(),
        ]);
    }

    /**
     * On a hosted journal the owner connects a project of their own machine through a one-time command.
     */
    private function hosted(): Setup
    {
        return new Setup(self::KEY, self::TITLE, [
            SetupStep::page('welcome', WelcomePage::class, ['continue' => 'connect']),
            SetupStep::page('connect', ConnectPage::class, ['repository' => 'repository', 'local' => 'local-command'])
                ->atStage(1),
            $this->localCommandStep(),
            $this->repositoryStep(),
            ...$this->connectedSteps(),
        ]);
    }

    /**
     * The step that connects a folder of any machine through a one-time command run in it.
     */
    private function localCommandStep(): SetupStep
    {
        return SetupStep::waiting(
            'local-command',
            LocalCommandPage::class,
            ['back' => 'connect'],
            [ConfirmSetupFolderCommand::CONNECTED => 'projects-connected'],
        )->atStage(2);
    }

    /**
     * The step that clones a GitHub repository into a new project, with a way back to the choice of where it is.
     */
    private function repositoryStep(): SetupStep
    {
        return SetupStep::waiting(
            'repository',
            RepositoryPage::class,
            ['back' => 'connect', 'cli' => 'local-command'],
            [ChooseSetupRepositoryCommand::CHOSEN => 'projects-connected'],
        )->atStage(2);
    }

    /**
     * The connected projects, with the way back to connecting another, and the setup's end.
     *
     * @return list<SetupStep>
     */
    private function connectedSteps(): array
    {
        return [
            SetupStep::page('projects-connected', ProjectsConnectedPage::class, [
                'another' => 'connect',
                'continue' => 'accounts',
            ])->atStage(3),
            SetupStep::page('accounts', AccountsPage::class, ['back' => 'projects-connected', 'continue' => 'ready'])
                ->atStage(4),
            SetupStep::last('ready', ReadyPage::class),
        ];
    }
}
