<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\WriteProjectInstructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Projects\Contracts\CheckoutFileWriter;
use Domain\Projects\Data\WriteProjectInstructionsData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageLock;

#[Handles(WriteProjectInstructionsCommand::class)]
final readonly class WriteProjectInstructionsHandler extends CommandHandler
{
    public function __construct(private CheckoutFileWriter $files) {}

    /**
     * Writes the file in the agent's folder, refused while an agent writes in that folder, and gives back its checkout.
     */
    public function handle(
        WriteProjectInstructionsCommand $command,
        Actor $actor,
        Actor $agent,
        Project $project,
        WriteProjectInstructionsData $data,
    ): ProjectCheckout {
        $checkout = $project->firstActiveCheckoutsOf($command->agentId)->getOrThrow(ProjectRefused::noCheckout());
        $storage = $project->getStorage($checkout->storage_id);
        $heldLocks = StorageLock::query()->heldNear($storage->location, $storage->identity)->get()->all();

        StorageLock::assertNotHeldByOthers($heldLocks, $actor->getKey());

        $this->files->replace($agent, $data->path, $data->seenHash, $data->text);

        return $checkout;
    }
}
