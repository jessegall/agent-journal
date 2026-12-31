<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Dispatching\Enums\DispatcherFault;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

/**
 * Ticks the dispatcher of each waiting work once, in the order read. One that breaks is set aside, the others go on.
 */
final readonly class RoundSignals
{
    public function __construct(private SignalPublisher $publisher, private ExceptionHandler $failures) {}

    /**
     * @param  Dispatchers  $dispatchers
     * @param  EngineIdentity  $engine
     * @param  list<WaitingWork>  $ready
     * @return list<Signal>
     */
    public function of(Dispatchers $dispatchers, EngineIdentity $engine, array $ready): array
    {
        $signals = [];

        foreach ($ready as $work) {
            try {
                foreach ($dispatchers->ofKey($work->key)->get()->tick($work) as $signal) {
                    $signals[] = $signal;
                }
            } catch (Throwable $failure) {
                $this->failures->report($failure);

                $this->publisher->setAside($engine, $work, DispatcherFault::Broke);
            }
        }

        return $signals;
    }
}
