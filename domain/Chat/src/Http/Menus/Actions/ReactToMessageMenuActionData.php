<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Gives the message the menu is bound to a reaction.
 */
#[TypeScript]
final class ReactToMessageMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'chat.react';

    public function __construct(
        public readonly string $reaction,
    ) {}
}
