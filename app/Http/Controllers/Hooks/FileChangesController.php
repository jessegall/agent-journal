<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Bus\CommandBus;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Takes the report of a run's folder scan, the files its working folder changed, from the agent container.
 */
final readonly class FileChangesController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the reported changes under the run the token names, refusing a report without a valid token.
     */
    public function __invoke(Request $request): Response
    {
        $run = DriverRun::query()->withToken((string) $request->bearerToken())->option();

        if ($run->isEmpty()) {
            return new Response('', Response::HTTP_UNAUTHORIZED);
        }

        $data = RecordFileChangesData::from($request->json()->all());
        $this->commands->dispatch(new RecordFileChangesCommand($run->get()->actor_id, $run->get()->id, $data));

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
