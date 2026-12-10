<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Layout\Data;

use App\Engine\Pages\Enums\Icon;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Navigation\Layout\Data\MenuRouteData;
use App\Deprecated\Http\Navigation\Layout\Data\MenuDialogData;
use App\Deprecated\Http\Navigation\Layout\Data\MenuCopyData;
use App\Deprecated\Http\Navigation\Layout\Data\MenuConfirmationData;

/**
 * One item of a menu, bound to the record the menu was opened on: its full key, its label, what it does (a route it
 * opens or sends, a dialog, a copy), the reason it cannot be used now, and the question it asks before it acts.
 *
 * @deprecated
 */
#[TypeScript]
final class LayoutMenuItemData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly MenuRouteData|MenuDialogData|MenuCopyData $operation,
        public readonly Icon|Optional $icon = new Optional(),
        public readonly string|Optional $disabledReason = new Optional(),
        public readonly MenuConfirmationData|Optional $confirmation = new Optional(),
    ) {}
}
