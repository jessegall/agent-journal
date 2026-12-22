<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Engine\Data\JournalData;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\CreationFormData;
use App\Http\Menus\Data\MenuGroupData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page's data: every prop it sends is one of its properties, filled from the container and its resolvers, and it
 * names the Inertia component that draws it.
 */
abstract class PageObject extends JournalData
{
    /**
     * The pages above this one in its path, the first page first; none for a page the sidebar leads to, and for a record
     * beside its list.
     *
     * @var ClosureLazy|list<BreadcrumbData>
     */
    #[Computed]
    public ClosureLazy|array $breadcrumbs {
        get => Lazy::closure($this->stepsAbove(...));
    }

    /**
     * Whether the shell shows its top bar above the page.
     */
    #[Computed]
    public ClosureLazy|bool $hasTopBar {
        get => Lazy::closure(fn (): bool => $this->showsTopBar());
    }

    /**
     * The Inertia component that draws the page, from its owner's pages folder.
     */
    abstract public function component(): string;

    /**
     * The groups the page adds to its menu, such as its new records, views and filters; none by default.
     *
     * @return list<MenuGroupData>
     */
    public function menuGroups(): array
    {
        return [];
    }

    /**
     * Whether the page wants the shell's top bar above it, which holds its path; a page that shows its path in a header
     * of its own does not.
     */
    protected function showsTopBar(): bool
    {
        return $this->stepsAbove() !== [];
    }

    /**
     * The pages above this one. A page whose address lies below another page's names them.
     *
     * @return list<BreadcrumbData>
     */
    protected function stepsAbove(): array
    {
        return [];
    }

    /**
     * The forms the actions of the page's menu open; none by default.
     *
     * @return list<CreationFormData>
     */
    public function menuForms(): array
    {
        return [];
    }
}
