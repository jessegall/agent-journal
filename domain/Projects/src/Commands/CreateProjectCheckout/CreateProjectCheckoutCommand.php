<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectCheckout;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectCheckoutResource;

/**
 * Gives the actor the project's own folder or a separate copy to work in, and ends the checkout it had on the project;
 * its card goes to the chat given, or else to the chat the actor works in now.
 *
 * @extends ProjectCommand<ProjectCheckoutResource>
 */
#[PageCommand(outcome: PageOutcome::NewRecord)]
#[Policy(Project::class, Authorize::Use)]
final readonly class CreateProjectCheckoutCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $projectId
     * @param  CreateProjectCheckoutData  $data
     * @param  Option<string>  $inboxId  the chat the checkout's card goes to; none for the chat the actor works in now
     */
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public CreateProjectCheckoutData $data,
        public Option $inboxId = new None(),
    ) {}
}
