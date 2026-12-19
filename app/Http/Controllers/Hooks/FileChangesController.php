<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Takes the report of a run's folder scan, the files its working folder changed, from the agent container.
 */
final readonly class FileChangesController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the reported changes under the run that reports them.
     */
    public function __invoke(Request $request): Response
    {
        $run = ActAsDriverRun::runOf($request);
        $data = RecordFileChangesData::validateAndCreate($request->json()->all());

        $this->commands->dispatch(new RecordFileChangesCommand($run->id, $data));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
