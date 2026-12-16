<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Domain\Chat\Enums\WindowOperation;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Applies one operation to a docked card in this tab, such as floating it as a window; it changes only what the tab shows.
 */
#[TypeScript]
final class WindowMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'chat.window';

    public function __construct(
        #[Ulid]
        public readonly string $cardId,
        public readonly WindowOperation $operation,
    ) {}
}
