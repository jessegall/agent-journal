<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Contracts;

use App\Deprecated\Bus\Command;
use App\Deprecated\Processes\Dtos\StopPreparation;
use App\Deprecated\Processes\Dtos\StopPreparationRequest;
use App\Deprecated\States\Contracts\HookReplyCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\Option;

/**
 * Prepares a stop before its final checks run, such as by the profile's STOP script.
 *
 * @deprecated
 */
interface StopPlanner
{
    /**
     * The command that prepares the stop as the request asks, run inside the stop hook; none when the stop needs no
     * preparation.
     *
     * @return Option<HookReplyCommand&Command<mixed>>
     */
    public function preparationCommand(StopPreparationRequest $request): Option;

    /**
     * How preparing the stop came out, from the record its command answered with; straight to the final checks
     * when no command ran.
     *
     * @param  Option<RecordIdentity>  $prepared
     */
    public function preparationOf(Option $prepared): StopPreparation;
}
