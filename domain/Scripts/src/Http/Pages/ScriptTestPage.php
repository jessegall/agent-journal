<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Scripts\Data\ScriptTestPanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Requests\ScriptTestRequest;
use Domain\Scripts\Http\Resolvers\ScriptTestPanelDataResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with one of its test runs beside it, the newest unless another is chosen.
 */
#[TypeScript]
#[PanelComponent('components/reader/ScriptTestPanel')]
#[ChildScreen('test', 'scripts.test', 'scripts.pages.test.label', Icon::Activity, 20)]
#[PageRequest(ScriptTestRequest::class)]
final class ScriptTestPage extends ScriptPanelPageLayout
{
    /**
     * @var LiveProp|Option<ScriptTestPanelData>
     */
    #[DataResolver(ScriptTestPanelDataResolver::class, reloadSignals: [ScriptEvent::class])]
    public LiveProp|Option $test;
}
