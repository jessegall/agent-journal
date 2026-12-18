<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ShareNativeCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Dto\CheckoutPlacement;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectRunCheckout;

#[Handles(ShareNativeCheckoutCommand::class)]
final readonly class ShareNativeCheckoutHandler extends CommandHandler
{
    /**
     * The child's share of the checkout its host's run mounted; none for a run without a checkout, a checkout that
     * ended, or a run of the child it already has a share for.
     *
     * @param  ShareNativeCheckoutCommand  $command
     * @param  Actor  $childActor
     * @return Option<ProjectCheckout>
     */
    public function handle(ShareNativeCheckoutCommand $command, Actor $childActor): Option
    {
        $shared = ProjectCheckout::query()->sharedForOccurrence($command->childActorId, $command->occurrence)->exists();
        $runCheckout = ProjectRunCheckout::query()->forRun($command->runId)->option();

        if ($shared) {
            return None::create();
        }

        foreach ($runCheckout as $mounted) {
            $owner = $mounted->checkout()->lockForUpdate()->firstOrFail();

            if ($owner->isActive()) {
                $placement = CheckoutPlacement::native($command->occurrence);
                $share = ProjectCheckout::createShare($childActor, $owner, $placement);

                return new Some($share);
            }
        }

        return None::create();
    }
}
