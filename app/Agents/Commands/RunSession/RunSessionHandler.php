<?php

declare(strict_types=1);

namespace App\Agents\Commands\RunSession;

use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Projects\Exceptions\ModelMissing;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Skills\SessionSkillService;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Starts the reserved turn once, through its session's driver, and watches it: a turn no longer reserved is left as it
 * is, and a session on a retired profile revision is refused.
 */
final readonly class RunSessionHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        private SessionSkillService $skills,
        private Dispatcher $jobs,
    ) {}

    /**
     * @throws StartRefused when what holds the turn's place belongs to something else
     */
    public function handle(RunSessionCommand $command): void
    {
        $turn = SessionTurn::findOfRequest($command->turnId)
            ?? throw ModelMissing::for(SessionTurn::class, $command->turnId);

        $session = AgentSession::findLockedForUpdate($turn->session_id);
        $turn = SessionTurn::findLockedById($turn->id);

        if ($turn->status !== SessionTurnStatus::Reserved || ! $session->isActive()
            || $session->departure_requested_at !== null) {
            return;
        }

        if (ProfileRevisionRetirement::isRetired($session->profile_key, $session->profile_revision)) {
            throw ProfileRefused::retiredRevision();
        }

        // A session is handed its skills once, at its first run; a later or taken-over run finds them handed.
        $this->skills->hand($session);
        $runId = $this->drivers->get($session->driver_key)->start($session, $turn);
        $turn->run($runId);
        $session->runIn($runId);
        $this->jobs->dispatch(new WatchTurn($turn->id));
    }
}
