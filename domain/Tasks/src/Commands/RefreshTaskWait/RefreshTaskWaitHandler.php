<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RefreshTaskWait;

use App\Projects\Exceptions\ModelMissing;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Resolvers\TaskStartWaitResolver;
use Domain\Tasks\Support\TaskStartWaitService;

final readonly class RefreshTaskWaitHandler extends TaskCommandHandler
{
    public function __construct(
        private TaskStartWaitService $waits,
        #[Resolver(lock: true)]
        private TaskStartWaitResolver $taskStartWaitResolver,
    ) {}

    /**
     * Reviews the wait under the graph lock, whoever's change asked for it: it ends once its task is started or ended, and otherwise names
     * the prerequisites still unmet under a newer version.
     *
     * @throws ModelMissing
     */
    public function handle(RefreshTaskWaitCommand $command): void
    {
        $this->waits->review($this->taskStartWaitResolver->forAnyoneWithId($command->waitId)->resolve());
    }
}
