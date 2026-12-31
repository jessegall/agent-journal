<?php

declare(strict_types=1);

namespace Domain\Code\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Domain\Code\Enums\CodeTabChoice;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Does the choice with the tab the menu is bound to.
 */
#[TypeScript]
final class CodeTabMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'code.tab';

    public function __construct(public readonly CodeTabChoice $choice) {}
}
