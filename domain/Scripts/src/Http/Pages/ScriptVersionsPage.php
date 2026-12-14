<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use Domain\Scripts\Data\ScriptVersionsPanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Resolvers\ScriptVersionsPanelDataResolver;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with its versions beside it, each to read and to turn back to.
 */
#[TypeScript]
final class ScriptVersionsPage extends ScriptPanelPageLayout
{
    public const string ROUTE = '/scripts/{script}/versions';

    /**
     * @var LiveProp|ScriptVersionsPanelData
     */
    #[DataResolver(ScriptVersionsPanelDataResolver::class, invalidatedBy: [ScriptEvent::class])]
    public LiveProp|ScriptVersionsPanelData $versions;

    #[Override]
    public static function key(): string
    {
        return 'versions';
    }

    #[Override]
    public static function label(): string
    {
        return __('scripts.pages.versions.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Reminder;
    }

    #[Override]
    public static function route(): string
    {
        return 'scripts.versions';
    }

    #[Override]
    public static function position(): int
    {
        return 40;
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/reader/ScriptVersionsPanel');
    }
}
