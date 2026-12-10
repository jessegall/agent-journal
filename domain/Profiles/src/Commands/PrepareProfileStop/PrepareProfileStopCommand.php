<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\PrepareProfileStop;

use App\Deprecated\Processes\Dtos\StopPreparationRequest;
use App\Deprecated\States\Contracts\HookReplyCommand;
use App\Deprecated\Support\Data\RecordIdentity;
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
