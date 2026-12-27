<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\NavigationItem;
use App\Engine\Projects\Contracts\ProjectFolderList;
use App\Http\AppContext\JournalPages;
use App\Http\AppContext\ShellData;
use App\Http\Data\PageActionData;
use App\Http\Menus\JournalMenu;
use App\Http\Pages\Contracts\PageResolver;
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
        private JournalPages $pages,
    ) {}

    /**
     * The frame's texts, with the menu of the journal, the folder of every domain that runs, and where the projects stand.
     */
    #[Override]
    public function resolve(): ShellData
    {
        $signOut = $this->urls->route('logout', absolute: false);
        $actions = array_map($this->actionOf(...), $this->pages->all());
        $menu = JournalMenu::of($actions, $signOut);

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
     * The entry of the menu that opens the page.
     */
    private function actionOf(NavigationItem $page): PageActionData
    {
        $address = $this->urls->route($page->routeName, absolute: false);

        return PageActionData::visit($page->label, $address)->withIcon($page->icon);
    }
}
