<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Http\Requests\LinkFolderRequest;
use Domain\Projects\Models\Project;
use Illuminate\Http\Response;

/**
 * Links the project whose code the link script sends to the folder it reports, and answers the script with the key it
 * keeps and the folder it copies the project into, one value a line.
 */
final readonly class UpdateProjectLinkController
{
    private const string REPORTED = "status=reported\n";

    public function __construct(private CommandBus $commands) {}

    /**
     * Keeps the report for the owner to confirm on the project page.
     */
    public function __invoke(LinkFolderRequest $request): Response
    {
        $code = $request->code();
        $project = Project::query()->waitingOnLinkCode($code)->option()->getOrThrow(ProjectRefused::linkCodeRefused());
        $data = UpdateProjectLinkData::from(['code' => $code, ...$request->reported()]);

        $this->commands->dispatch(new UpdateProjectLinkCommand($project->id, $data));

        return new Response(self::REPORTED, 202, ['Content-Type' => 'text/plain']);
    }
}
