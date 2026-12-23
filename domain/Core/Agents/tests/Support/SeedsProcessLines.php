<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Data\ProcessActivityData;
use App\Engine\Shell\Data\QueuedAgentData;
use App\Engine\Shell\Data\RunningProcessData;
use App\Engine\Shell\Enums\ProcessorUse;

/**
 * Makes the agents that wait in line for a place to run a process, and the processes that hold the places.
 */
trait SeedsProcessLines
{
    /**
     * The actor waiting for the minutes, or a native child of it.
     *
     * @param  string  $actorId
     * @param  int  $minutes
     * @param  Option<string>  $nativeKey
     * @return QueuedAgentData
     */
    private function waitingAgent(string $actorId, int $minutes, Option $nativeKey = new None()): QueuedAgentData
    {
        return QueuedAgentData::from([
            'actorId' => $actorId,
            'nativeSubagentKey' => $nativeKey,
            'subject' => 'inbox:9',
            'minutesWaiting' => $minutes,
        ]);
    }

    /**
     * A process of the actor that runs for 46 minutes without using the processor.
     */
    private function runningProcess(string $actorId, string $name, string $lastLine): RunningProcessData
    {
        return RunningProcessData::from([
            'processId' => '01jcccccccccccccccccccccccc',
            'actorId' => $actorId,
            'name' => $name,
            'activity' => ProcessActivityData::from([
                'minutesRunning' => 46,
                'isOutputKnown' => true,
                'processorUse' => ProcessorUse::Idle,
                'minutesSilent' => new Some(40),
            ]),
            'lastLine' => new Some($lastLine),
        ]);
    }
}
