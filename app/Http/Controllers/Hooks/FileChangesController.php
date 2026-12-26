<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\CallerResolver;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Http\Middleware\ActAsDriverRun;
use App\Http\Requests\FileChangeStoreRequest;
use Illuminate\Http\Response;

/**
 * Takes the report of a run's folder scan, the files its working folder changed, from the agent container.
 */
final readonly class FileChangesController
{
    public function __construct(private CommandBus $commands, private CallerResolver $callers) {}

    /**
     * Records the reported changes under the run that reports them, those of a child agent's command under its own run.
     */
    public function __invoke(FileChangeStoreRequest $request): Response
    {
        $data = RecordFileChangesData::validateAndCreate($request->json()->all());
        $run = $this->callers->runOfCall(ActAsDriverRun::recordOf($request), $data->call);

        $this->commands->dispatch(new RecordFileChangesCommand($run->id, $data));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
