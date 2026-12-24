<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs\Concerns;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Models\Project;
use Illuminate\Container\Container;

/**
 * Fails the transfer of a job that broke off.
 */
trait FailsTransfer
{
    /**
     * Fails the transfer, so its window never goes on waiting.
     */
    public function failed(): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);
        $data = UpdateProjectTransferData::failed();

        foreach (Project::findById($this->projectId) as $project) {
            $commands->dispatch(new UpdateProjectTransferCommand($project->id, $this->transferId, $data));
        }
    }
}
