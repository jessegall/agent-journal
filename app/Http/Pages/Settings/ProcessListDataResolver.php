<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\CurrentActor;
use App\Engine\Shell\Models\Process;
use App\Http\Data\ProcessListData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingProcessesRequest;
use App\Http\Support\ProcessListReader;
use Override;

/**
 * The processes of the whole journal that the viewer may see, with the one the address names open.
 *
 * @implements PageResolver<ProcessListData>
 */
final readonly class ProcessListDataResolver implements PageResolver
{
    public function __construct(
        private SettingProcessesRequest $request,
        private CurrentActor $current,
        private ProcessListReader $lists,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ProcessListData
    {
        $processes = Process::query();

        Process::limitToViewer($processes, $this->current->actor());

        return $this->lists->listOf($processes, $this->request->openedId());
    }
}
