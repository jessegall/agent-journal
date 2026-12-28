<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Shell\Events\ProcessLineEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ProcessListData;
use App\Http\Layouts\Settings\ProcessesPageLayout;
use App\Http\Middleware\CloseMissingPanel;
use App\Http\Requests\SettingProcessShowRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Processes section with the output of one process open in its list, as a link from elsewhere shows it.
 */
#[TypeScript]
#[PageRequest(SettingProcessShowRequest::class)]
#[Route('/settings/processes/{process}', 'settings.processes.show', self::MIDDLEWARE)]
final class ProcessOutputPage extends ProcessesPageLayout
{
    /**
     * A process that is gone leads to the list alone.
     */
    private const array MIDDLEWARE = ['auth', CloseMissingPanel::class.':settings.processes'];

    /**
     * The same list with the process of the address open, so it is read anew for each address.
     */
    #[DataResolver(ProcessListDataResolver::class, reloadSignals: [ProcessLineEvent::class])]
    public LiveProp|ProcessListData $processes;
}
