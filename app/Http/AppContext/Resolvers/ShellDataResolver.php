<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Projects\Contracts\ProjectFolderList;
use App\Enums\Icon;
use App\Http\AppContext\ShellData;
use App\Http\Data\PageActionData;
use App\Http\Menus\JournalMenu;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\OwnerCheck;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The texts and addresses of the frame around every page.
 *
 * @implements PageResolver<ShellData>
 */
final readonly class ShellDataResolver implements PageResolver
{
    public function __construct(
        private UrlGenerator $urls,
        private DomainRegistry $domains,
        private Journal $journal,
        private OwnerCheck $owner,
    ) {}

    /**
     * The frame's texts, with the menu of the journal, the folder of every domain that runs, and where the projects stand.
     */
    #[Override]
    public function resolve(): ShellData
    {
        $signOut = $this->urls->route('logout', absolute: false);
        $help = $this->urls->route('help', absolute: false);
        $menu = JournalMenu::of($this->pages(), $help, $signOut);

        $owners = array_map(
            static fn (Domain $domain): string => DomainFolder::of($domain::class),
            $this->domains->domains(),
        );

        $folders = [];

        foreach ($this->journal->extensions()->implementing(ProjectFolderList::class)->make() as $list) {
            $folders = [...$folders, ...$list->folders()];
        }

        return ShellData::withMenu($menu, $owners, $folders);
    }

    /**
     * The pages the menu of the journal leads to: its settings, and for an owner its users.
     *
     * @return list<PageActionData>
     */
    private function pages(): array
    {
        $settings = PageActionData::visit(
            __('core.app_context.navigation.navigation_of.label.settings'),
            $this->urls->route('settings', absolute: false),
        );

        if (! $this->owner->passes()) {
            return [$settings->withIcon(Icon::Settings)];
        }

        $users = PageActionData::visit(
            __('core.app_context.navigation.navigation_of.label.users'),
            $this->urls->route('users.index', absolute: false),
        );

        return [$settings->withIcon(Icon::Settings), $users->withIcon(Icon::User)];
    }
}
