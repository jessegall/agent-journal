<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Deprecated\Http\Navigation\Contracts\MenuProvider;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\Menu;
use App\Deprecated\Http\Navigation\Declarations\MenuItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\Setups\AccountsPage;
use App\Deprecated\Http\Pages\Setups\ConnectPage;
use App\Deprecated\Http\Pages\Setups\Data\SetupCursorData;
use App\Deprecated\Http\Pages\Setups\Data\SetupOptionData;
use App\Deprecated\Http\Pages\Setups\LocalCommandPage;
use App\Deprecated\Http\Pages\Setups\ProjectsConnectedPage;
use App\Deprecated\Http\Pages\Setups\ReadyPage;
use App\Deprecated\Http\Pages\Setups\RepositoryPage;
use App\Deprecated\Http\Pages\Setups\SetupsPage;
use App\Deprecated\Http\Pages\Setups\WelcomePage;
use App\Deprecated\Http\Resolvers\Setups\SetupContinueChoiceResolver;
use App\Deprecated\Http\Resolvers\Setups\SetupMenuSubject;
use App\Deprecated\Http\Resolvers\Setups\SetupMenuSubjectResolver;
use App\Deprecated\Http\Resolvers\Setups\SetupRestartChoiceResolver;
use App\Deprecated\Http\Resolvers\Setups\SetupStartChoiceResolver;
use App\Deprecated\Records\Contracts\TypeProvider;
use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\Resources\SetupRunResource;

/**
 * The setups' pages: each step of a setup, the Setups list in Settings and the menu on each of its rows.
 *
 * @deprecated
 */
final class SetupPageCatalogue implements MenuProvider, TypeProvider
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
