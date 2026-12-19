<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use App\Http\Screens\Exceptions\ChildScreenRefused;

/**
 * The child pages each domain registers, by the page they extend, filled once while the journal boots; it holds class names
 * only.
 */
interface ChildScreenRegistry
{
    /**
     * Adds a child screen to the children of the page it extends; refused when the page has a child of its key already.
     *
     * @param  class-string  $page
     * @return void
     *
     * @throws ChildScreenRefused
     */
    public function add(string $page): void;

    /**
     * The child screens registered for a parent page, by their position and then their key.
     *
     * @template TParent of object
     *
     * @param  class-string<TParent>  $parent
     * @return list<class-string<TParent&ChildScreen>>
     */
    public function childrenOf(string $parent): array;

    /**
     * The child screens of a parent page as its tabs, each at its address for the parent's route values.
     *
     * @param  class-string  $parent
     * @param  array<string, string>  $parameters
     * @return list<ChildScreenTabData>
     */
    public function tabsOf(string $parent, array $parameters): array;

    /**
     * The panel beside a page with its child screens as tabs, for the page's route values, closing to the page alone.
     *
     * @param  class-string  $parent
     * @param  string  $key
     * @param  string  $label
     * @param  array<string, string>  $parameters
     * @param  string  $pageRoute
     * @param  Option<class-string>  $openPage
     * @return PagePanelData
     */
    public function panelOf(
        string $parent,
        string $key,
        string $label,
        array $parameters,
        string $pageRoute,
        Option $openPage = new None(),
    ): PagePanelData;
}
