<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Processes\Contracts\StopPlanner;
use App\Processes\Dtos\StopPreparation;
use App\Processes\Dtos\StopPreparationRequest;
use App\Support\Data\RecordIdentity;
use Domain\Profiles\Commands\PrepareProfileStop\PrepareProfileStopCommand;
use Domain\Profiles\Commands\PrepareProfileStop\PrepareProfileStopHandler;
use Domain\Profiles\Contracts\ProfileScriptReader;
use Domain\Profiles\Enums\ProfileRunStatus;
use Domain\Profiles\Resolvers\ProfileRunResolver;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Prepares a stop by the STOP handler of the profile's script: the stop hook runs PrepareProfileStopCommand, and the
 * run it leaves says how the stop goes on.
 */
final readonly class ProfileStopPreparation implements StopPlanner
{
    public function __construct(private ProfileScriptReader $profiles) {}

    public function preparationCommand(StopPreparationRequest $request): Option
    {
        $script = $this->profiles->scriptAt($request->profileKey, $request->startRevision);

        if (! $script->handles(PrepareProfileStopHandler::TRIGGER)) {
            return None::create();
        }

        return Some::create(new PrepareProfileStopCommand($request));
    }

    public function preparationOf(Option $prepared): StopPreparation
    {
        return $prepared->map($this->preparationOfRun(...))->getOrCall(StopPreparation::finalVerifications(...));
    }

    private function preparationOfRun(RecordIdentity $prepared): StopPreparation
    {
        $run = ProfileRunResolver::one($prepared->id)->resolve();

        return match ($run->status) {
            ProfileRunStatus::Running, ProfileRunStatus::Suspended => StopPreparation::preparing(),
            ProfileRunStatus::FinalVerifications => StopPreparation::finalVerifications(),
            ProfileRunStatus::Returned => StopPreparation::returnToActor((string) $run->message),
            ProfileRunStatus::Held => StopPreparation::held((string) $run->message),
        };
    }
}
