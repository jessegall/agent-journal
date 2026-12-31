<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Data\HoldingProcessData;

/**
 * An agent's container that is to be replaced, such as after an update, while commands it started there still run; it is
 * replaced once they ended.
 */
final class CommandsStillRunning extends DomainRefusal
{
    /**
     * @var list<HoldingProcessData>
     */
    private array $processes = [];

    /**
     * Refuses to replace the container while the processes run.
     *
     * @param  list<HoldingProcessData>  $processes
     * @return self
     */
    public static function holding(array $processes): self
    {
        $names = array_column($processes, 'name');
        $message = __('core.engine.drivers.commands_still_running', ['commands' => implode(', ', $names)]);

        $refusal = new self('driver_start.commands_running', $message);

        $refusal->processes = $processes;

        return $refusal;
    }

    /**
     * The processes it waits for.
     *
     * @return list<HoldingProcessData>
     */
    public function processes(): array
    {
        return $this->processes;
    }
}
