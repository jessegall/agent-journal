<?php

declare(strict_types=1);

namespace App\Http\View\Home;

use App\Data\Pages\HomeData;
use App\Data\Pages\HomeWindowData;
use App\Navigation\Contracts\ClientOwnerAvailability;
use App\Support\ClientDeclarations;
use App\Support\Views\SavedLayouts;
use App\Web\Declarations\RegisteredPage;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Home: its saved layouts, the windows the switched-on owners offer it in their order, and the sections of its bar.
 * Each window's data is a prop of its own, which HomeWindows sends when the window asks for it.
 */
#[TypeScript]
final class HomePage extends Data
{
    public readonly Lazy|HomeData $home;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ClientDeclarations::class)]
        public readonly ClientDeclarations $declarations,
        #[Hidden, FromContainer(SavedLayouts::class)]
        public readonly SavedLayouts $layouts,
        #[Hidden, FromContainer(ClientOwnerAvailability::class)]
        public readonly ClientOwnerAvailability $owners,
    ) {
        $this->home = Lazy::closure(fn () => $this->resolveHome());
    }

    // ----------[ Resolvers ]----------

    private function resolveHome(): HomeData
    {
        $windows = array_values(
            array_filter($this->declarations->pages(), fn (RegisteredPage $page) => $page->page->homePosition !== null),
        );

        usort(
            $windows,
            fn (
                RegisteredPage $one,
                RegisteredPage $other,
            ) => [
                $one->page->homePosition,
                $one->key,
            ] <=> [
                $other->page->homePosition,
                $other->key,
            ],
        );

        $owners = array_count_values(array_map(fn (RegisteredPage $page) => $page->owner->key, $windows));

        $panes = [];

        foreach ($windows as $page) {
            if ($page->window === null || ! $this->owners->isAvailable($page->owner)) {
                continue;
            }

            $panes[] = HomeWindowData::build()
                ->paneKey($owners[$page->owner->key] === 1 ? $page->owner->key : $page->key)
                ->key($page->key)
                ->propName($page->propName)
                ->title($page->page->title)
                ->icon($page->page->icon)
                ->place($page->page->place)
                ->finish();
        }

        return HomeData::build()
            ->layouts($this->layouts->layouts(array_map(fn (HomeWindowData $pane) => $pane->paneKey, $panes)))
            ->windows($panes)
            ->barSections($this->declarations->sectionsIn(RegisteredPage::HOME, 'bar'))
            ->finish();
    }
}
