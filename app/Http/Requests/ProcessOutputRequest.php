<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Actors\CurrentActor;
use App\Engine\Shell\Models\Process;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of the page about the output of one process.
 */
#[Scoped]
final class ProcessOutputRequest extends RecordRequest
{
    /**
     * The process the address names; not found when it is gone, was no process of the line, or the viewer may not see it.
     */
    #[Override]
    public function record(): Process
    {
        $processes = Process::query()->startedByTool()->withoutOutput();

        Process::limitToViewer($processes, $this->makeApi(CurrentActor::class)->actor());

        return $processes->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the id of the process.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'process';
    }
}
