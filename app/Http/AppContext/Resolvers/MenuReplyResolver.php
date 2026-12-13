<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuReplyData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Http\Request;
use Override;

/**
 * The menu one opening asks for: the mark in menuTarget, answered under the opening's id in menuOpening.
 *
 * @implements PageResolver<MenuReplyData>
 */
final readonly class MenuReplyResolver implements PageResolver
{
    public const string TARGET = 'menuTarget';

    public const string OPENING = 'menuOpening';

    public function __construct(private Request $request, private ContextMenuRegistry $menus, private CurrentActor $current) {}

    #[Override]
    public function resolve(): MenuReplyData
    {
        $mark = $this->request->string(self::TARGET)->toString();
        $opening = $this->request->string(self::OPENING)->toString();

        return $this->menus->replyTo($opening, $mark, $this->current->actor());
    }
}
