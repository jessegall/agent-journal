<?php

declare(strict_types=1);

namespace App\Shell\Commands\OpenShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SelectedProjectScope;
use PhpOption\Option;

/**
 * Opens a shell request for the actor's operation, or answers the one it still has open.
 */
final readonly class OpenShellRequestHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Project>  $project
     * @param  ShellRequestResolver<Option<ShellRequest>>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(new SelectedProjectScope())]
        private ProjectResolver $project,

        #[Optional, Lock]
        #[Scoped(ShellRequestResolver::BY_ACTOR, ShellRequestResolver::FOR_OPERATION, ShellRequestResolver::STILL_OPEN)]
        private ShellRequestResolver $request,

    ) {}

    public function handle(OpenShellRequestCommand $command): ShellRequest
    {
        $actor = $command->actor();

        $open = $this->request->resolve();

        if ($open->isDefined()) {
            return $open->get();
        }

        return $this->project->resolve()->createShellRequest($actor, $command);
    }
}
