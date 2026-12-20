<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuReplyData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\PageMenu;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\OptionalInput;
use Illuminate\Http\Request;
use Override;

/**
 * The menu one opening requests: the mark in menuTarget, answered under the opening's id in menuOpening.
 *
 * @implements PageResolver<MenuReplyData>
 */
final readonly class MenuReplyResolver implements PageResolver
{
    /**
     * The target.
     */
    public const string TARGET = 'menuTarget';

    /**
     * The opening.
     */
    public const string OPENING = 'menuOpening';

    /**
     * The address of the page whose menu goes below the menu the mark names.
     */
    public const string PAGE = 'menuPage';

    public function __construct(
        private Request $request,
        private ContextMenuRegistry $menus,
        private CurrentActor $current,
    ) {}

    /**
     * The menu the mark names, with the menu of the page below it when the opening names the page.
     */
    #[Override]
    public function resolve(): MenuReplyData
    {
        $mark = $this->request->string(self::TARGET)->toString();
        $opening = $this->request->string(self::OPENING)->toString();
        $reply = $this->menus->replyTo($opening, $mark, $this->current->actor());

        return OptionalInput::stringOf($this->request, self::PAGE)
            ->flatMap($this->pageMenuOf(...))
            ->map($reply->withPageMenu(...))
            ->getOrElse($reply);
    }

    /**
     * The menu of the page at the address, as the actor opens it; none for a route that draws no page.
     *
     * @param  string  $address
     * @return Option<MenuData>
     */
    private function pageMenuOf(string $address): Option
    {
        $request = MenuRequest::of(PageMenu::KEY, $address, $this->current->actor());

        return $this->menus->open($request);
    }
}
