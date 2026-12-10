<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\OpenShellRequest;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;

/**
 * Opens a shell request for the actor's operation, or answers the one it still has open.
 *
 * @deprecated
 */
final readonly class OpenShellRequestHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Project>  $project
     * @param  ShellRequestResolver<Option<ShellRequest>>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProjectResolver $project,

        #[Optional, Lock]
        private ShellRequestResolver $request,

    ) {}

    public function handle(OpenShellRequestCommand $command): ShellRequest
    {
        $actor = $command->actor();

        $open = $this->request->byActor($command->actor())->forOperation($command->operation, $command->bindingDigest)->stillOpen()->resolve();

        if ($open->isDefined()) {
            return $open->get();
        }

        return $this->project->selectedBy($command->projectSelectionKey)->resolve()->createShellRequest($actor, $command);
    }
}
