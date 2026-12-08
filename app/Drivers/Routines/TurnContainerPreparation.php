<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\RoutineRecord;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerService;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Drivers\Routines\Data\ContainerCredential;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Drivers\Routines\Data\TurnInput;
use App\Sessions\Models\SessionTurn;

final readonly class TurnContainerPreparation
{
    public const string TOKEN_PURPOSE = 'journal-turn-token';

    public function __construct(private DriverService $drivers, private AgentContainerService $containers) {}

    public function read(TurnInput $input): ReadTurnContainerStart
    {
        return RoutineRecord::reader(ReadTurnContainerStart::class, $input);
    }

    public function driver(AgentSession $session): ContainerDriver
    {
        $driver = $this->drivers->get($session->driver_key);

        if (! $this->isContainerDriver($driver)) {
            throw RoutineActionFailed::withCode('container_driver_unavailable');
        }

        return $driver;
    }

    public function start(AgentSession $session, SessionTurn $turn): ContainerStart
    {
        return $this->containers->routineStart($this->driver($session), $session, $turn);
    }

    public function store(ContainerStart $start, SessionTurn $turn): StoredContainerStart
    {
        $credential = ContainerCredential::from([
            'purpose' => self::TOKEN_PURPOSE,
            'owner' => $turn->session_id,
            'generation' => $turn->id,
        ]);

        return StoredContainerStart::fromTransport($start, $credential);
    }

    /** @phpstan-assert-if-true ContainerDriver $driver */
    private function isContainerDriver(AgentDriver $driver): bool
    {
        return $driver instanceof ContainerDriver;
    }
}
