<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;

/**
 * An action whose fields can be filled in from the place of the automation, such as with the agent of the chat.
 */
interface FillsInInput extends ConfiguresAction
{
    /**
     * The input with what the place gives for the fields nobody filled in, and with the id of a record that is named. A
     * field stays out while there is nothing to fill in.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $place
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    public function filledIn(Actor $actor, RecordReference $place, array $input): array;
}
