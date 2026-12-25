<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ShareNativeCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Dto\CheckoutLocation;
use Domain\Projects\Models\ProjectCheckout;

#[Handles(ShareNativeCheckoutCommand::class)]
final readonly class ShareNativeCheckoutHandler extends CommandHandler
{
    /**
     * The child's share of the checkout its host's run mounted; none for a run without a checkout, a checkout that
     * is no longer there, or a run of the child it already has a share for.
     *
     * @param  ShareNativeCheckoutCommand  $command
     * @param  DriverRun  $run
     * @param  Actor  $childActor
     * @return Option<ProjectCheckout>
     */
    public function handle(ShareNativeCheckoutCommand $command, DriverRun $run, Actor $childActor): Option
    {
        $shared = ProjectCheckout::query()->sharedForOccurrence($command->childActorId, $command->occurrence)->exists();

        if ($shared) {
            return None::create();
        }

        $location = CheckoutLocation::native($command->occurrence);
        $owner = ProjectCheckout::query()->forRun($run->asResource())->lockForUpdate()->option();

        return $owner->map(ProjectCheckout::createShare($childActor, ?, $location));
    }
}
