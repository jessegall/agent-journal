<?php

declare(strict_types=1);

namespace App\Setups;

use App\Http\Pages\Setups\LocalCommandPage;
use App\Http\Pages\Setups\ProjectsConnectedPage;
use App\Http\Pages\Setups\ReadyPage;
use App\Http\Pages\Setups\WelcomePage;
use App\Installation\Contracts\AppContext;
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
            SetupStep::page('welcome', WelcomePage::class, ['continue' => 'ready']),
            SetupStep::last('ready', ReadyPage::class),
        ]);
    }

    /**
     * On a hosted journal the owner connects a project of their own machine through a one-time command.
     */
    private function hosted(): Setup
    {
        return new Setup(self::KEY, self::TITLE, [
            SetupStep::page('welcome', WelcomePage::class, ['continue' => 'local-command']),
            SetupStep::waiting(
                'local-command',
                LocalCommandPage::class,
                ['back' => 'welcome'],
                [ConfirmSetupFolderCommand::CONNECTED => 'projects-connected'],
            ),
            SetupStep::page('projects-connected', ProjectsConnectedPage::class, [
                'another' => 'local-command',
                'continue' => 'ready',
            ]),
            SetupStep::last('ready', ReadyPage::class),
        ]);
    }
}
