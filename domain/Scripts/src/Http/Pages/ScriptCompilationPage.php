<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Data\PageComponentData;
use App\Http\Screens\Attributes\Route;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the check of its working copy beside it: its problems, when it has any. It is the page the address of the
 * script alone opens.
 */
#[TypeScript]
#[Route('/scripts/{script}', 'scripts.show')]
final class ScriptCompilationPage extends ScriptPanelPageLayout
{
    #[Override]
    public static function key(): string
    {
        return 'check';
    }

    #[Override]
    public static function label(): string
    {
        return __('scripts.pages.compilation.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Todos;
    }

    #[Override]
    public static function route(): string
    {
        return 'scripts.show';
    }

    #[Override]
    public static function position(): int
    {
        return 10;
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/reader/ScriptCompilationPanel');
    }
}
