<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Http\Requests\ProjectCheckoutRequest;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Gives an agent the other folder choice in its project, as that agent, while it runs no turn.
 */
#[Policy(ProjectCheckout::class, Authorize::Update)]
final readonly class SwitchProjectCheckoutController
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private DriverRunStore $runs,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Creates the agent's checkout of the other choice and goes back, with a line saying it is being prepared.
     */
    public function __invoke(ProjectCheckoutRequest $request): RedirectResponse
    {
        $checkout = $request->record();

        $this->assertIdle($checkout);

        $this->current->actingAs(
            $checkout->actor_id,
            fn (): ProjectCheckoutResource => $this->createOpposite($checkout),
        );

        $this->inertia->flash(self::NOTICE, __('projects.checkout_menu.switched'));

        return $this->redirect->back();
    }

    /**
     * Refuses while the checkout's agent runs a turn, whose files would change under it.
     */
    private function assertIdle(ProjectCheckout $checkout): void
    {
        if ($this->runs->exists(DriverRunFilters::byActors($checkout->actor_id)->open())) {
            throw ProjectRefused::agentWorking();
        }
    }

    /**
     * The agent's new checkout of the choice it did not have.
     */
    private function createOpposite(ProjectCheckout $checkout): ProjectCheckoutResource
    {
        $data = CreateProjectCheckoutData::new($checkout->mode->opposite());

        $command = new CreateProjectCheckoutCommand($checkout->project_id, $data);

        return $this->commands->dispatch($command);
    }
}
