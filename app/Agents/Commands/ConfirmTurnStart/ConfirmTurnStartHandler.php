<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\AgentContainerHandoff;
use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class ConfirmTurnStartHandler implements CommandHandler
{
    public function __construct(
        private Dispatcher $jobs,
        private AgentContainerHandoff $handoff,
    ) {}

    public function handle(ConfirmTurnStartCommand $command): bool
    {
        return $this->handoff->run(
            $command->turnId,
            fn (SessionTurn $turn, AgentSession $session) => $this->confirm($turn, $session, $command->containerId),
        );
    }

    private function confirm(SessionTurn $turn, AgentSession $session, string $containerId): bool
    {
        if ($turn->container_id !== $containerId) {
            return false;
        }

        if ($turn->status === SessionTurnStatus::Running) {
            return true;
        }

        if ($turn->status !== SessionTurnStatus::Reserved) {
            return false;
        }

        $turn->run($containerId);
        $session->runIn($containerId);
        $this->jobs->dispatch(new WatchTurn($turn->id));

        return true;
    }
}
