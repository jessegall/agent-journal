<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Deprecated\Processes\Contracts\StopPlanner;
use App\Deprecated\Processes\Dtos\StopPreparation;
use App\Deprecated\Processes\Dtos\StopPreparationRequest;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Profiles\Commands\PrepareProfileStop\PrepareProfileStopCommand;
use Domain\Profiles\Commands\PrepareProfileStop\PrepareProfileStopHandler;
use Domain\Profiles\Contracts\ProfileScriptReader;
use Domain\Scripts\Enums\ScriptRunStatus;
use Domain\Scripts\Resolvers\ScriptRunResolver;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Prepares a stop by the STOP handler of the profile's script: the stop hook runs PrepareProfileStopCommand, and the
 * run it leaves says how the stop goes on.
 *
 * @deprecated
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
        $run = ScriptRunResolver::one($prepared->id)->resolve();

        return match ($run->status) {
            ScriptRunStatus::Running, ScriptRunStatus::Suspended => StopPreparation::preparing(),
            ScriptRunStatus::FinalVerifications => StopPreparation::finalVerifications(),
            ScriptRunStatus::Returned => StopPreparation::returnToActor((string) $run->message),
            ScriptRunStatus::Held => StopPreparation::held((string) $run->message),
        };
    }
}
