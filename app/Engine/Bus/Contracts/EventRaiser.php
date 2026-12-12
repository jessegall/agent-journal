<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A model that raises an event for each change it makes to itself.
 */
interface EventRaiser
{
    /**
     * Gives the event to the running command, which sends it after its transaction commits.
     */
    public function raise(BusMessage $event): void;
}
