<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestartProjectCheckout;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Generator;

#[Handles(RestartProjectCheckoutCommand::class)]
final readonly class RestartProjectCheckoutHandler extends CommandHandler
{
    /**
     * The checkout, being prepared again by its job after the commit.
     *
     * @param  RestartProjectCheckoutCommand  $command
     * @param  Project  $project
     * @return Generator<int, BusMessage, mixed, ProjectCheckout>
     */
    public function handle(RestartProjectCheckoutCommand $command, Project $project): Generator
    {
        $checkout = $project->getCheckout($command->checkoutId);

        $project->restartCheckout($checkout);

        yield new PrepareProjectCheckout($command->projectId, $checkout->operation_id);

        return $checkout;
    }
}
