<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordRunCheckout;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectRunCheckout;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Handles(RecordRunCheckoutCommand::class)]
final readonly class RecordRunCheckoutHandler extends CommandHandler
{
    /**
     * The record of the actor's ready checkout for the run; none when the actor has no ready checkout.
     *
     * @param  DriverRun  $run
     * @return Option<ProjectRunCheckout>
     */
    public function handle(DriverRun $run): Option
    {
        $checkout = ProjectCheckout::query()
            ->activeOf($run->actor_id)
            ->withStatus(ProjectCheckoutStatus::Ready)
            ->lockForUpdate()
            ->option();

        foreach ($checkout as $ready) {
            return new Some(ProjectRunCheckout::create($ready, $run));
        }

        return None::create();
    }
}
