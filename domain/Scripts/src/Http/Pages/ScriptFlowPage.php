<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Data\PageComponentData;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the flow of its compiled working copy beside it.
 */
#[TypeScript]
final class ScriptFlowPage extends ScriptPanelPageLayout
{
    public const string ROUTE = '/scripts/{script}/flow';

    public static function key(): string
    {
        return 'flow';
    }

    public static function label(): string
    {
        return 'Flow';
    }

    public static function icon(): Icon
    {
        return Icon::Sequence;
    }

    public static function route(): string
    {
        return 'scripts.flow';
    }

    public static function position(): int
    {
        return 15;
    }

    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/reader/ScriptFlowPanel');
    }
}
