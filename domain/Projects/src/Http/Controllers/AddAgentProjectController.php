<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\GiveProjectToChat\GiveProjectToChatCommand;
use Domain\Projects\Http\Requests\AddAgentProjectRequest;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Illuminate\Http\RedirectResponse;

/**
 * Gives an agent a project beside the ones it holds; the agent works in it from its next message on.
 */
#[Policy(Agent::class, Authorize::Update)]
final readonly class AddAgentProjectController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * Creates the checkout as that agent, and gives the project to the one chat the user has with it; with several it is
     * not known which one is meant.
     */
    public function __invoke(AddAgentProjectRequest $request, Agent $agent): RedirectResponse
    {
        $command = new CreateProjectCheckoutCommand($request->projectId(), $request->checkoutData());

        $this->current->actingAs(
            $agent->actor_id,
            fn (): ProjectCheckoutResource => $this->commands->dispatch($command),
        );

        $filters = InboxFilters::writableBy($this->current->actor())->alsoWith(
            $this->actors->actorOf($agent->actor_id),
        );

        $chats = $this->inboxes->findMany($filters->limit(2));

        if (count($chats) === 1) {
            $this->commands->dispatch(new GiveProjectToChatCommand($request->projectId(), $chats->firstOrFail()->id));
        }

        return $this->responder->backWithNotice(__('projects.agent_projects.added'));
    }
}
