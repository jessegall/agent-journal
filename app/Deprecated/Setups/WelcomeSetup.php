<?php

declare(strict_types=1);

namespace App\Deprecated\Setups;

use App\Deprecated\Http\Pages\Setups\AccountsPage;
use App\Deprecated\Http\Pages\Setups\ConnectPage;
use App\Deprecated\Http\Pages\Setups\LocalCommandPage;
use App\Deprecated\Http\Pages\Setups\ProjectsConnectedPage;
use App\Deprecated\Http\Pages\Setups\ReadyPage;
use App\Deprecated\Http\Pages\Setups\RepositoryPage;
use App\Deprecated\Http\Pages\Setups\WelcomePage;
use App\Deprecated\Installation\Contracts\AppContext;
use App\Deprecated\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;
use App\Deprecated\Setups\Commands\ConfirmSetupFolder\ConfirmSetupFolderCommand;
use App\Deprecated\Setups\Dtos\Support\Setup;
use App\Deprecated\Setups\Dtos\Support\SetupStep;

/**
 * The setup a new journal opens with: a welcome, then the way into the journal.
 *
 * @deprecated
 */
final readonly class WelcomeSetup
{
    public const string KEY = 'journal.welcome';

    private const string TITLE = 'Journal setup';

    public function __construct(private AppContext $context) {}

    public function declare(): Setup
    {
        $connectChoices = [
            'repository' => 'repository',
            $this->localChoice() => 'local-command',
        ];

        return new Setup(self::KEY, self::TITLE, [
            SetupStep::page('welcome', WelcomePage::class, ['continue' => 'connect']),
            SetupStep::page('connect', ConnectPage::class, $connectChoices)->atStage(1),
            $this->localCommandStep(),
            $this->repositoryStep(),
            ...$this->connectedSteps(),
        ]);
    }

    /**
     * The connect step's choice of a project on the owner's machine: a local project on a hosted journal, a folder
     * of this machine on a journal that runs on it.
     */
    private function localChoice(): string
    {
        if ($this->context->isHosted()) {
            return 'local';
        }

        return 'folder';
    }

    /**
     * The step that connects a folder of any machine through a one-time command run in it; on a journal of the
     * owner's machine it is the Choose a folder step while the system bridge is off.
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
            [ChooseSetupRepositoryCommand::SELECTED => 'projects-connected'],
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
