<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\SystemLogEntryPanelData;
use App\Http\Layouts\Settings\SystemLogPageLayout;
use App\Http\Requests\SettingSystemLogShowRequest;
use App\Http\Requests\SystemLogEntryRequest;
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
 * The system log with the details of one entry in the panel beside it.
 */
#[TypeScript]
#[ChildAddress('{entry}', 'settings.system-log.show')]
#[PanelComponent('pages/settings/partials/SystemLogEntryPanel')]
#[ChildScreen('entry', 'settings.system-log.show', 'core.pages.settings.system_log.entry_label', Icon::Activity, 10)]
#[PageRequest(SettingSystemLogShowRequest::class)]
final class SystemLogEntryPage extends SystemLogPageLayout
{
    #[Hidden, FromContainer(SystemLogEntryRequest::class)]
    public SystemLogEntryRequest $request;

    /**
     * The entry the address names, with the labels of its details.
     */
    #[DataResolver(SystemLogEntryPanelDataResolver::class)]
    public ClosureLazy|SystemLogEntryPanelData $systemLogEntry;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panelTabs(): array
    {
        return [ChildScreenTabData::ofPage(self::class, ['entry' => $this->request->recordId()])];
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
