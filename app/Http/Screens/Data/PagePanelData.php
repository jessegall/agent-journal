<?php

declare(strict_types=1);

namespace App\Http\Screens\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\PanelMenu;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The panel beside a page that shows its child pages as tabs, headed by the open one's name when it has none: the open
 * page with the component that draws it, and the address of the page without the panel when it can close. The key names
 * the sort of page, whose panel keeps one width.
 */
#[TypeScript]
final class PagePanelData extends JournalData
{
    /**
     * What the button that closes the panel does.
     */
    #[Computed]
    public string $closeLabel {
        get => __('core.child_pages.panel.close_label');
    }

    /**
     * What the button does that leads from an open record back to its list.
     */
    #[Computed]
    public string $backLabel {
        get => __('core.child_pages.panel.back_label');
    }

    /**
     * What the splitter beside the panel does.
     */
    #[Computed]
    public string $widthLabel {
        get => __('core.child_pages.panel.width_label');
    }

    /**
     * The panel's menu with Close panel; none for a panel that cannot be closed.
     *
     * @var Option<MenuData>
     */
    #[Computed]
    public Option $menu {
        get => $this->menuOf();
    }

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  list<ChildScreenTabData>  $tabs
     * @param  string|Optional  $openKey
     * @param  PageComponentData|Optional  $component
     * @param  string|Optional  $closeHref
     * @param  string|Optional  $heading  the open panel's name, shown in place of the tabs of a panel with fewer than two
     * @param  string|Optional  $backHref  the address of the list the open record stands in; left out for any other page
     * @param  string|Optional  $recordHref  the address the pages of the open record stand below
     * @param  bool|Optional  $hasCustomHeader  whether the open page draws the header of the panel itself
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[DataCollectionOf(ChildScreenTabData::class)]
        public readonly array $tabs,
        public readonly string|Optional $openKey = new Optional(),
        public readonly PageComponentData|Optional $component = new Optional(),
        public readonly string|Optional $closeHref = new Optional(),
        public readonly string|Optional $heading = new Optional(),
        public readonly string|Optional $backHref = new Optional(),
        public readonly bool|Optional $hasCustomHeader = new Optional(),
        public readonly string|Optional $recordHref = new Optional(),
    ) {}

    /**
     * The same panel with a record open at its address, and the way back to the list it stands in.
     */
    public function withRecord(string $recordHref, string $listHref): self
    {
        return clone ($this, [
            'recordHref' => $recordHref,
            'backHref' => $listHref,
        ]);
    }

    /**
     * The same panel with the cards that open as its tabs after its own, and the one the address names open.
     *
     * @param  list<ChildCardData>  $cards
     * @return self
     */
    public function withCards(array $cards): self
    {
        $tabs = array_map(static fn (ChildCardData $card): ChildScreenTabData => $card->asTab(), $cards);
        $panel = clone ($this, ['tabs' => [...$this->tabs, ...$tabs]]);

        foreach ($cards as $card) {
            if ($card->opensWithPage) {
                return clone ($panel, [
                    'openKey' => $card->key,
                    'component' => $card->component,
                    'heading' => $card->label,
                ]);
            }
        }

        return $panel;
    }

    /**
     * The panel's menu with Close panel; none for a panel that cannot be closed.
     *
     * @return Option<MenuData>
     */
    private function menuOf(): Option
    {
        if ($this->closeHref instanceof Optional) {
            return new None();
        }

        return Option::fromValue(PanelMenu::ofPanel($this->key, $this->closeLabel, $this->closeHref));
    }

    /**
     * The panel of a page whose child screens are its tabs, with the open one's key, component and name, none for the page
     * alone, and the address that closes it.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  list<ChildScreenTabData>  $tabs
     * @param  Option<class-string>  $openPage  the child screen whose panel is open
     * @param  string  $closeHref
     * @return self
     */
    public static function ofChildScreens(
        string $key,
        string $label,
        array $tabs,
        Option $openPage,
        string $closeHref,
    ): self {
        $openKey = $openPage
            ->map(static fn (string $page): string => ChildScreen::of($page)->key)
            ->getOrCall(Optional::create(...));

        $openComponent = $openPage->map(PanelComponent::of(...));
        $component = $openComponent->getOrCall(Optional::create(...));

        $heading = $openPage
            ->map(self::nameOf(?, $tabs))
            ->getOrCall(Optional::create(...));

        $hasCustomHeader = $openPage->filter(PanelComponent::hasHeaderOf(...))
            ->map(static fn (): bool => true)
            ->getOrCall(Optional::create(...));

        return new self(
            $key,
            $label,
            $tabs,
            $openKey,
            $component,
            $closeHref,
            $heading,
            hasCustomHeader: $hasCustomHeader,
        );
    }

    /**
     * The name of the open child screen: what its tab says, or else what the screen is called.
     *
     * @param  class-string  $page
     * @param  list<ChildScreenTabData>  $tabs
     * @return string
     */
    private static function nameOf(string $page, array $tabs): string
    {
        $screen = ChildScreen::of($page);
        $tab = array_find($tabs, static fn (ChildScreenTabData $tab): bool => $tab->key === $screen->key);

        return $tab->label ?? $screen->label();
    }
}
