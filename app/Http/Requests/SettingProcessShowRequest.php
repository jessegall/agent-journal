<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Actors\CurrentActor;
use App\Engine\Shell\Models\Process;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page about the output of one process.
 */
#[Scoped]
final class SettingProcessShowRequest extends SettingRequest
{
    /**
     * The process the address names; not found when it is gone, stood in no line, or the viewer may not see it.
     */
    public function record(): Process
    {
        return once($this->findProcess(...));
    }

    /**
     * The id of the process the address names.
     */
    public function processId(): string
    {
        return (string) $this->route('process');
    }

    /**
     * The process among those the viewer may see.
     */
    private function findProcess(): Process
    {
        $processes = Process::query()->startedByTool()->withoutOutput();

        Process::limitToViewer($processes, $this->container->make(CurrentActor::class)->actor());

        return $processes->findOrFail($this->processId());
    }
}
