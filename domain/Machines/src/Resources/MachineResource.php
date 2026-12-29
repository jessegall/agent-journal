<?php

declare(strict_types=1);

namespace Domain\Machines\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Data\MachineRoomData;
use Domain\Machines\Enums\MachineStatus;
use Illuminate\Support\Carbon;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The name and connection state of a machine.
 */
#[TypeScript]
#[Generated('resource-shapes')]
final class MachineResource extends JournalResource implements MachineContract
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
     * @param  Option<string>  $updateRefused
     * @param  Option<MachineRoomData>  $loadedRoom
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
        public readonly Option $updateRefused,
        public readonly Option $loadedRoom,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function room(): MachineRoomData
    {
        return $this->loadedRoom->getOrThrow(RelationNotSelected::named('room'));
    }
}
