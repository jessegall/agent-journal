<?php

declare(strict_types=1);

namespace App\Shell\Commands\OpenShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Projects\SelectedProject;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Resolver;

final readonly class OpenShellRequestHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private SelectedProject $projects,

    ) {}

    public function handle(OpenShellRequestCommand $command): string
    {
        $actor = $command->dispatchedBy();

        $openRequest = $this->request->openFor($actor, $command->operation, $command->bindingDigest);
        $open = $openRequest->locked()->optional()->resolve();

        if ($open->isDefined()) {
            return $open->get()->getKey();
        }

        return ShellRequest::create($this->projects->find(), $actor, $command)->getKey();
    }
}
