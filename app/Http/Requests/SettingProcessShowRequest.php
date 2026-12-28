<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Models\Process;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of the list of processes with one of them open.
 */
#[Scoped]
final class SettingProcessShowRequest extends SettingProcessesRequest
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedId(): Option
    {
        return new Some($this->record()->id);
    }

    /**
     * The process the address names; not found when it is gone, stood in no line, or the viewer may not see it.
     */
    private function record(): Process
    {
        return once($this->findProcess(...));
    }

    /**
     * The process among those the viewer may see.
     */
    private function findProcess(): Process
    {
        $processes = Process::query()->startedByTool()->withoutOutput();

        Process::limitToViewer($processes, $this->container->make(CurrentActor::class)->actor());

        return $processes->findOrFail((string) $this->route('process'));
    }
}
