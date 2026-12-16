<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Shows all lines of what the menu is open on, or fewer; it changes only what the page shows.
 */
#[TypeScript]
final class SetExpandedMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'chat.set-expanded';

    public function __construct(
        public readonly string $subject,
        public readonly bool $isExpanded,
    ) {}
}
