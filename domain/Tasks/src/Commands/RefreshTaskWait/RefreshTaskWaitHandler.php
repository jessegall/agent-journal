<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RefreshTaskWait;

use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Locked;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\TaskStartWaitResolver;
use Domain\Tasks\Support\TaskStartWaitService;

final readonly class RefreshTaskWaitHandler extends TaskCommandHandler
{
    /**
     * @param  TaskStartWaitResolver<TaskStartWait>  $wait
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private TaskStartWaitResolver $wait,

        // ----------[ Dependencies ]----------

        private TaskStartWaitService $waits,

    ) {}

    /**
     * Reviews the wait under the graph lock, whoever's change asked for it: it ends once its task is started or ended, and otherwise names
     * the prerequisites still unmet under a newer version.
     *
     * @throws ModelMissing
     */
    public function handle(RefreshTaskWaitCommand $command): void
    {
        $this->waits->review($this->wait->forAnyoneWithId($command->waitId)->resolve());
    }
}
