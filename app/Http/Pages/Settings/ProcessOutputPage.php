<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Events\ProcessEvent;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ProcessOutputData;
use App\Http\Layouts\Settings\ProcessesPageLayout;
use App\Http\Requests\ProcessOutputRequest;
use App\Http\Requests\SettingProcessShowRequest;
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
 * The Processes section with the output of one process in the panel beside it.
 */
#[TypeScript]
#[PageRequest(SettingProcessShowRequest::class)]
#[ChildAddress('{process}', 'settings.processes.show')]
#[PanelComponent('pages/settings/partials/ProcessOutputPanel')]
#[ChildScreen('output', 'settings.processes.show', 'core.pages.settings.processes.output_label', Icon::Terminal, 10)]
final class ProcessOutputPage extends ProcessesPageLayout
{
    #[Hidden, FromContainer(ProcessOutputRequest::class)]
    public ProcessOutputRequest $request;

    /**
     * The process as it stands now, read again as it starts and ends.
     */
    #[DataResolver(ProcessOutputDataResolver::class, reloadSignals: [ProcessEvent::class])]
    public LiveProp|ProcessOutputData $processOutput;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panelTabs(): array
    {
        return [ChildScreenTabData::ofPage(self::class, ['process' => $this->request->recordId()])];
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
