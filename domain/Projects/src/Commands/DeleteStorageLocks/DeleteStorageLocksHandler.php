<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteStorageLocks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\StorageLock;

#[Handles(DeleteStorageLocksCommand::class)]
final readonly class DeleteStorageLocksHandler extends CommandHandler
{
    /**
     * Deletes the actor's locks and gives them back.
     *
     * @param  DeleteStorageLocksCommand  $command
     * @return array<int, StorageLock>
     */
    public function handle(DeleteStorageLocksCommand $command): array
    {
        $locks = StorageLock::query()->forActor($command->actorId)->get()->all();

        foreach ($locks as $lock) {
            $lock->delete();
        }

        return $locks;
    }
}
