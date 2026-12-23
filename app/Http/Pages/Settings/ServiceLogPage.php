<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ServiceLogData;
use App\Http\Layouts\Settings\ServicesPageLayout;
use App\Http\Requests\ServiceLogRequest;
use App\Http\Requests\SettingServiceLogRequest;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildScreenTabData;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Services section with the log of one container in the panel beside it.
 */
#[TypeScript]
#[ChildAddress('{container}', 'settings.services.log')]
#[PanelComponent('pages/settings/partials/ServiceLogPanel')]
#[ChildScreen('log', 'settings.services.log', 'core.pages.settings.services.log_label', Icon::Terminal, 10)]
#[PageRequest(SettingServiceLogRequest::class)]
final class ServiceLogPage extends ServicesPageLayout
{
    #[Hidden, FromContainer(ServiceLogRequest::class)]
    public ServiceLogRequest $request;

    /**
     * The last lines of the log of the container the address names.
     */
    #[DataResolver(ServiceLogResolver::class)]
    public ClosureLazy|ServiceLogData $serviceLog;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panelTabs(): array
    {
        return [ChildScreenTabData::ofPage(self::class, $this->request->addressValues())];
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
