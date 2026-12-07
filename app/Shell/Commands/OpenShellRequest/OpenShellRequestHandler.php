<?php

declare(strict_types=1);

namespace App\Shell\Commands\OpenShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Projects\SelectedProject;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ShellRequest::class, [
    new PredicateScope('byActor', new Bind('actor')),
    new PredicateScope('forOperation', new Bind('operation'), new Bind('bindingDigest')),
    new PredicateScope('stillOpen'),
])]

/**
 * Opens a shell request for the actor's operation, or answers the one it still has open.
 */
final readonly class OpenShellRequestHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<Option<ShellRequest>>  $openRequest
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ShellRequestResolver $openRequest,

        // ----------[ Dependencies ]----------

        private SelectedProject $projects,

    ) {}

    public function handle(OpenShellRequestCommand $command): string
    {
        $actor = $command->actor();

        $open = $this->openRequest->resolve();

        if ($open->isDefined()) {
            return $open->get()->getKey();
        }

        return $this->projects->find()->createShellRequest($actor, $command)->getKey();
    }
}
