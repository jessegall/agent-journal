<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Health\Events\HealthEvent;
use App\Engine\Health\Events\HealthMeasured;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\Health\HealthMeasurePanelData;
use App\Http\Layouts\Settings\HealthPageLayout;
use App\Http\Requests\HealthMeasureRequest;
use App\Http\Requests\SettingHealthShowRequest;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildScreenTabData;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Health section with one measure in the panel beside it.
 */
#[TypeScript]
#[PageRequest(SettingHealthShowRequest::class)]
#[ChildAddress('{measure}', 'settings.health.show')]
#[PanelComponent('pages/settings/partials/HealthMeasurePanel')]
#[ChildScreen('check', 'settings.health.show', 'core.pages.settings.health.check_label', Icon::Activity, 10)]
final class HealthMeasurePage extends HealthPageLayout
{
    #[Hidden, FromContainer(HealthMeasureRequest::class)]
    public HealthMeasureRequest $request;

    /**
     * The measure the address names.
     */
    #[DataResolver(HealthMeasurePanelResolver::class, reloadSignals: [HealthMeasured::class, HealthEvent::class])]
    public LiveProp|HealthMeasurePanelData $healthMeasure;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panelTabs(): array
    {
        $measure = $this->request->measure();
        $tab = ChildScreenTabData::ofPage(self::class, [HealthMeasureRequest::MEASURE => $measure->value]);

        return [$tab->named($measure->label())];
    }

    /**
     * The page itself is the open panel.
     *
     * @return Option<class-string<self>>
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return new Some(self::class);
    }
}
