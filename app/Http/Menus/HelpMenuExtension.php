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
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\PageMenuActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Screens\Dto\PageAddress;
use App\Http\Screens\PageAddressReader;
use Illuminate\Support\Str;
use Override;

/**
 * Adds Help at the end of the menu of a page, which opens the help about the subject of that page; nothing on a page
 * there is no help about. A page beside a list has the menu of that list, so its help is about the list.
 */
#[ExtendsMenu(PageMenu::KEY)]
final readonly class HelpMenuExtension implements MenuExtension
{
    public function __construct(
        private PageAddressReader $addresses,
        private Journal $journal,
        private HelpLibrary $library,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        return $this->subjectKeyAt((string) parse_url($request->subject, PHP_URL_PATH))
            ->flatMap($this->library->subjectOf(...))
            ->map(self::itemFor(...))
            ->map($menu->withItemIn(PageMenu::SEARCH, ?))
            ->getOrElse($menu);
    }

    /**
     * The key of the subject of the page at the address: that of its domain, or for a page of the journal itself the word
     * its address starts with, such as settings.
     *
     * @param  string  $path
     * @return Option<string>
     */
    private function subjectKeyAt(string $path): Option
    {
        return $this->addresses->pageAt($path)
            ->flatMap($this->classOf(...))
            ->map(fn (JournalClass $class): string => $this->keyOfOwner($class->owner)
                ->getOrElse(Str::of($path)->ltrim('/')->before('/')->toString()));
    }

    /**
     * The page at the address with the domain it belongs to.
     *
     * @param  PageAddress  $address
     * @return Option<JournalClass<object>>
     */
    private function classOf(PageAddress $address): Option
    {
        return Option::fromValue(array_find(
            $this->journal->pages()->all(),
            static fn (JournalClass $class): bool => $class->name === $address->page,
        ));
    }

    /**
     * The key of the domain a page belongs to; none for a page of the journal itself.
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
