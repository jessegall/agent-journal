<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ClearTaskFocus;

use App\States\Contracts\Work\AgentFocusStore;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Resolvers\TaskResolver;

final readonly class ClearTaskFocusHandler extends TaskCommandHandler
{
    public function __construct(private AgentFocusStore $focuses) {}

    public function handle(ClearTaskFocusCommand $command): void
    {
        $this->focuses->clearFocus($command->dispatchedBy(), TaskResolver::byId($command->taskId)->locked()->one()->resolve());
    }
}
