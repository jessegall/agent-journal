<?php

declare(strict_types=1);

namespace App\Setups;

use App\Http\Pages\Setups\ReadyPage;
use App\Http\Pages\Setups\WelcomePage;
use App\Setups\Dtos\Support\Setup;
use App\Setups\Dtos\Support\SetupStep;

/**
 * The setup a new journal opens with: a welcome, then the way into the journal.
 */
final readonly class WelcomeSetup
{
    public const string KEY = 'journal.welcome';

    public function declare(): Setup
    {
        return new Setup(self::KEY, 'Welcome to your journal', [
            SetupStep::page('welcome', WelcomePage::class, ['continue' => 'ready']),
            SetupStep::last('ready', ReadyPage::class),
        ]);
    }
}
