<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\JournalClass;
use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpSubject;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Controllers\RenderPageController;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\PageMenuActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuItemData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Override;

/**
 * Adds Help at the end of the menu of a page, which opens the help about the subject of that page; nothing on a page
 * there is no help about.
 */
#[ExtendsMenu(PageMenu::KEY)]
final readonly class HelpMenuExtension implements MenuExtension
{
    public function __construct(private Request $request, private Journal $journal, private HelpLibrary $library) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        return $this->subjectKey()
            ->flatMap($this->library->subjectOf(...))
            ->map(self::itemFor(...))
            ->map(static fn (MenuItemData $item): MenuData => $menu->withItemIn(PageMenu::SEARCH, $item))
            ->getOrElse($menu);
    }

    /**
     * The key of the subject of the open page: that of its domain, or for a page of the journal itself the word its route
     * starts with, such as settings.
     *
     * @return Option<string>
     */
    private function subjectKey(): Option
    {
        $route = $this->request->route();
        $page = $route->defaults[RenderPageController::PAGE] ?? null;
        $owned = array_find(
            $this->journal->pages()->all(),
            static fn (JournalClass $class): bool => $class->name === $page,
        );

        return Option::fromValue($owned)->map(
            fn (JournalClass $class): string => $this->keyOfOwner($class->owner)
                ->getOrElse(Str::before((string) $route->getName(), '.')),
        );
    }

    /**
     * The key of the domain that owns a page; none for a page of the journal itself.
     *
     * @param  string  $owner
     * @return Option<string>
     */
    private function keyOfOwner(string $owner): Option
    {
        $domain = array_find(
            $this->journal->domains()->make(),
            static fn (Domain $running): bool => $running::class === $owner,
        );

        return Option::fromValue($domain)->map(DomainRegistry::keyOf(...));
    }

    /**
     * The item that opens the first page about the subject.
     */
    private static function itemFor(HelpSubject $subject): MenuItemData
    {
        $label = __('core.http.menus.page_menu.help');
        $page = PageActionData::visit($label, HelpAddress::of($subject->pages[0]));

        return MenuItemData::action('help', $label, PageMenuActionData::from(['page' => $page]), Icon::Help);
    }
}
