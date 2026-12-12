<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use Domain\Scripts\Data\ScriptTestPanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Resolvers\ScriptTestPanelDataResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with one of its test runs beside it, the newest unless another is chosen.
 */
#[TypeScript]
final class ScriptTestPage extends ScriptPanelPageLayout
{
    public const string ROUTE = '/scripts/{script}/test';

    /**
     * @var LiveProp|ScriptTestPanelData|null
     */
    #[DataResolver(ScriptTestPanelDataResolver::class, invalidatedBy: [ScriptEvent::class])]
    public LiveProp|ScriptTestPanelData|null $test;

    public static function key(): string
    {
        return 'test';
    }

    public static function label(): string
    {
        return 'Test';
    }

    public static function icon(): Icon
    {
        return Icon::Activity;
    }

    public static function route(): string
    {
        return 'scripts.test';
    }

    public static function position(): int
    {
        return 20;
    }

    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/reader/ScriptTestPanel');
    }
}
