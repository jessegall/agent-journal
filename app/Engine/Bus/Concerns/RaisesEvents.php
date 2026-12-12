<?php

declare(strict_types=1);

namespace App\Engine\Bus\Concerns;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventRaiser;
use App\Engine\Bus\MessageCollector;
use Illuminate\Container\Container;

/**
 * Raises a model's events through the running command.
 *
 * @phpstan-require-implements EventRaiser
 */
trait RaisesEvents
{
    /**
     * Gives the event to the running command, which sends it after its transaction commits.
     */
    final public function raise(BusMessage $event): void
    {
        Container::getInstance()->make(MessageCollector::class)->collect($event);
    }
}
