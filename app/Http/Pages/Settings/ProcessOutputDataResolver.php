<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Models\Process;
use App\Http\Data\ProcessItemData;
use App\Http\Data\ProcessOutputData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Requests\SettingProcessShowRequest;
use Override;

/**
 * The process the address names with the last lines it printed.
 *
 * @implements PageResolver<ProcessOutputData>
 */
final readonly class ProcessOutputDataResolver implements PageResolver, PlacedResolver
{
    /**
     * The most lines of its output shown.
     */
    private const int LINE_LIMIT = 2000;

    public function __construct(
        private SettingProcessShowRequest $request,
        private ProcessReader $processes,
        private ActorNameReader $names,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ProcessOutputData
    {
        $observation = $this->processes->read($this->request->record()->id, self::LINE_LIMIT);
        $process = $observation->process;
        $agentName = $this->names->nameOf($process->actorId);
        $href = route('settings.processes.show', $process->id);

        return ProcessOutputData::from([
            'process' => ProcessItemData::ofObservation($observation, $agentName, $href),
            'command' => $process->command,
            'output' => $process->output,
            'emptyText' => $observation->memoryReason->getOrElse(__('core.process.no_output')),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Process::class, $this->request->processId());
    }
}
