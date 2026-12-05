<?php

declare(strict_types=1);

namespace App\Setups;

use App\Http\Pages\Setups\AccountsPage;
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

    private const string TITLE = 'Welcome to your journal';

    public function __construct(private AppContext $context) {}

    public function declare(): Setup
    {
        if ($this->context->isHosted()) {
            return $this->hosted();
        }

        return new Setup(self::KEY, self::TITLE, [
            SetupStep::page('welcome', WelcomePage::class, ['continue' => 'machine-folder']),
            SetupStep::waiting(
                'machine-folder',
                MachineFolderPage::class,
                ['back' => 'welcome', 'cli' => 'local-command', 'repository' => 'repository'],
                [ChooseSetupFolderCommand::CHOSEN => 'projects-connected'],
            ),
            $this->localCommandStep('machine-folder'),
            $this->repositoryStep('machine-folder'),
            ...$this->connectedSteps('machine-folder'),
        ]);
    }

    /**
     * On a hosted journal the owner connects a project of their own machine through a one-time command.
     */
    private function hosted(): Setup
    {
        return new Setup(self::KEY, self::TITLE, [
            SetupStep::page('welcome', WelcomePage::class, ['continue' => 'local-command']),
            $this->localCommandStep('welcome'),
            $this->repositoryStep('local-command'),
            ...$this->connectedSteps('local-command'),
        ]);
    }

    /**
     * The step that connects a folder of any machine through a one-time command run in it.
     */
    private function localCommandStep(string $backStep): SetupStep
    {
        return SetupStep::waiting(
            'local-command',
            LocalCommandPage::class,
            ['back' => $backStep, 'repository' => 'repository'],
            [ConfirmSetupFolderCommand::CONNECTED => 'projects-connected'],
        );
    }

    /**
     * The step that clones a GitHub repository into a new project, with a way back to the step that offered it.
     */
    private function repositoryStep(string $backStep): SetupStep
    {
        return SetupStep::waiting(
            'repository',
            RepositoryPage::class,
            ['back' => $backStep, 'cli' => 'local-command'],
            [ChooseSetupRepositoryCommand::CHOSEN => 'projects-connected'],
        );
    }

    /**
     * The connected projects, with the way back to the step that connects another, and the setup's end.
     *
     * @return list<SetupStep>
     */
    private function connectedSteps(string $returnStep): array
    {
        return [
            SetupStep::page('projects-connected', ProjectsConnectedPage::class, [
                'another' => $returnStep,
                'continue' => 'accounts',
            ]),
            SetupStep::page('accounts', AccountsPage::class, ['back' => 'projects-connected', 'continue' => 'ready']),
            SetupStep::last('ready', ReadyPage::class),
        ];
    }
}
