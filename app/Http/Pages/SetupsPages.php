<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Navigation\Contracts\MenuProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Menu;
use App\Http\Navigation\Declarations\MenuItem;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Setups\AccountsPage;
use App\Http\Pages\Setups\ConnectPage;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\LocalCommandPage;
use App\Http\Pages\Setups\MachineFolderPage;
use App\Http\Pages\Setups\ProjectsConnectedPage;
use App\Http\Pages\Setups\ReadyPage;
use App\Http\Pages\Setups\RepositoryPage;
use App\Http\Pages\Setups\SetupsPage;
use App\Http\Pages\Setups\WelcomePage;
use App\Http\Resolvers\Setups\SetupContinueChoiceResolver;
use App\Http\Resolvers\Setups\SetupMenuSubject;
use App\Http\Resolvers\Setups\SetupMenuSubjectResolver;
use App\Http\Resolvers\Setups\SetupRestartChoiceResolver;
use App\Http\Resolvers\Setups\SetupStartChoiceResolver;
use App\Records\Contracts\TypeProvider;
use App\Setups\Enums\SetupStatus;
use App\Setups\Models\SetupRun;
use App\Setups\Resources\SetupRunResource;

/**
 * The setups' pages: each step of a setup, the Setups list in Settings and the menu on each of its rows.
 */
final class SetupsPages implements MenuProvider, TypeProvider
{
    public const string SETUP_ACTIONS = 'setups.setup-actions';

    public function menus(): array
    {
        return [
            Menu::record('setup-actions', 'Setup actions', 'run')
                ->forSubject(SetupRun::linkType(), SetupMenuSubject::class, SetupMenuSubjectResolver::class),
        ];
    }

    public function menuItems(): array
    {
        return [
            MenuItem::fromSubject('setup-continue', 'Continue', self::SETUP_ACTIONS, SetupContinueChoiceResolver::class)
                ->withIcon(Icon::Continue)
                ->inGroup('run', 10),
            MenuItem::fromSubject('setup-start', 'Start', self::SETUP_ACTIONS, SetupStartChoiceResolver::class)
                ->withIcon(Icon::Start)
                ->inGroup('run', 20),
            MenuItem::fromSubject('setup-restart', 'Restart', self::SETUP_ACTIONS, SetupRestartChoiceResolver::class)
                ->withIcon(Icon::Restart)
                ->inGroup('run', 30),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the setups module.
     */
    public function types(): array
    {
        return [
            SetupCursorData::class,
            SetupRunResource::class,
            SetupStatus::class,
            SetupsPage::class,
            WelcomePage::class,
            ConnectPage::class,
            SetupOptionData::class,
            ReadyPage::class,
            LocalCommandPage::class,
            MachineFolderPage::class,
            AccountsPage::class,
            RepositoryPage::class,
            ProjectsConnectedPage::class,
        ];
    }

    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Setups', 'setups');
    }
}
