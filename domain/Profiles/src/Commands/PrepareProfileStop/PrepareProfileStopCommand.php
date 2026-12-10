<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\PrepareProfileStop;

use App\Processes\Dtos\StopPreparationRequest;
use App\States\Contracts\HookReplyCommand;
use App\Support\Data\RecordIdentity;
use Domain\Profiles\ProfileCommand;

/**
 * Runs the STOP handler of a session's profile script for one stop, inside the stop hook; only the stop of a session
 * on a profile runs it.
 *
 * @extends ProfileCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class PrepareProfileStopCommand extends ProfileCommand implements HookReplyCommand
{
    public function __construct(public StopPreparationRequest $request) {}
}
