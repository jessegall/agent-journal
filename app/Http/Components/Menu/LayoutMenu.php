<?php

declare(strict_types=1);

namespace App\Http\Components\Menu;

use App\Http\Components\Component\Component;
use App\Navigation\Layout\LayoutMenuData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A record's actions menu with its actions button, bound to the record the server built it for.
 */
#[TypeScript]
final class LayoutMenu extends Component
{
    protected const string RENDERER = 'components/Menu/LayoutMenu';

    public function __construct(string $key, public readonly LayoutMenuData $menu)
    {
        parent::__construct($key);
    }
}
