<?php

declare(strict_types=1);

namespace Domain\Machines\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use Domain\Machines\Data\MachineRoomData;
use Domain\Machines\Enums\MachineStatus;

/**
 * A machine as other domains get it: who connected it, what it runs and the room it has.
 */
interface MachineContract extends ApiRecord
{
    /**
     * The user it belongs to.
     */
    public string $actorId { get; }

    /**
     * The name it goes by; none while it waits on its line.
     *
     * @var Option<string>
     */
    public Option $name { get; }

    /**
     * The drivers it reported.
     *
     * @var list<string>
     */
    public array $drivers { get; }

    /**
     * Whether its last contact still permits new work.
     */
    public bool $isOnline { get; }

    /**
     * Whether it is online, offline or connected twice.
     */
    public MachineStatus $status { get; }

    /**
     * Why its program last refused a newer one; none when it did not.
     *
     * @var Option<string>
     */
    public Option $updateRefused { get; }

    /**
     * Its reserved and available places.
     *
     * @return MachineRoomData
     *
     * @throws RelationNotSelected when the room was not asked for
     */
    public function room(): MachineRoomData;
}
