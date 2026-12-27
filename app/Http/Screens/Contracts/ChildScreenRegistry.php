<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;

/**
 * The child pages the domains that run list, by the page they extend.
 */
interface ChildScreenRegistry
{
    /**
     * The child screens registered for a parent page, by their position and then their key.
     *
     * @template TParent of object
     *
     * @param  class-string<TParent>  $parent
     * @return list<class-string<TParent>>
     */
    public function childrenOf(string $parent): array;

    /**
     * The child screens of a parent page as its tabs, each at its address for the parent's route values. One the viewer may
     * not open is left out.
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
     * @param  array<string, string>  $openParameters  the route values of the open page, for one that shows a record
     * @return PagePanelData
     */
    public function panelOf(
        string $parent,
        string $key,
        string $label,
        array $parameters,
        string $pageRoute,
        Option $openPage = new None(),
        array $openParameters = [],
    ): PagePanelData;
}
