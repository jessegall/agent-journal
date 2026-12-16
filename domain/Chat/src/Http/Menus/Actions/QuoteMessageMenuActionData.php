<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Quotes the message the menu is bound to in the composer.
 */
#[TypeScript]
final class QuoteMessageMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'chat.quote';
}
