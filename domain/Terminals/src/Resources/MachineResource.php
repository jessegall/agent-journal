<?php

declare(strict_types=1);

namespace Domain\Terminals\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Terminals\Data\MachineRoomData;
use Domain\Terminals\Enums\MachineStatus;
use Illuminate\Support\Carbon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The name and connection state of a machine.
 */
#[TypeScript]
#[Generated('resource-shapes')]
final class MachineResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $name  absent while the machine waits on its line
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  list<string>  $drivers
     * @param  bool  $isOnline
     * @param  MachineStatus  $status
     * @param  MachineRoomData  $room
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $name,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly array $drivers,
        public readonly bool $isOnline,
        public readonly MachineStatus $status,
        public readonly MachineRoomData $room,
    ) {}
}
