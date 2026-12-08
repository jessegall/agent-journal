<?php

declare(strict_types=1);

namespace App\Drivers\Concerns;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\AgentContainerLabel;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\RoutineContainerDriver;
use App\Drivers\Dtos\RunExit;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\Enums\WorkAdmission;
use App\Drivers\Routines\SubmitAgentContainerRoutine;
use App\Drivers\Routines\TurnContainerPreparation;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use PhpOption\None;
use PhpOption\Option;

/**
 * A driver whose turns the journal runs, each in a container of its image.
 *
 * @phpstan-require-implements AgentDriver
 * @phpstan-require-implements RoutineContainerDriver
 */
trait RunsInContainers
{
    use ChecksOfferedSettings;

    public function __construct(
        private readonly SubmitAgentContainerRoutine $routines,
        private readonly TurnContainerPreparation $preparation,
        private readonly DockerApi $docker,
        private readonly SessionDriverLock $locks,
    ) {}

    public function assertStartableByJournal(): void {}

    public function assertChangeableByJournal(): void {}

    public function workAdmission(): WorkAdmission
    {
        return WorkAdmission::RunByJournal;
    }

    public function queueTurn(AgentSession $session, SessionTurn $turn): bool
    {
        return $this->routines->queueTurn($session, $turn);
    }

    public function start(AgentSession $session, SessionTurn $turn, AgentContainerAccess $access): string
    {
        $this->queueTurn($session, $turn);

        return $turn->container_id ?? throw RoutineActionWaiting::forRun($turn->id);
    }

    public function startDigest(AgentSession $session, SessionTurn $turn): string
    {
        $start = $this->preparation->start($session, $turn);

        return $start->digest();
    }

    /**
     * How the turn's container ended: cleanly on exit code 0, else failed with the last line it printed; none while it
     * runs or before it ran.
     *
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurn $turn): Option
    {
        $containerId = $turn->container_id;

        if ($containerId === null) {
            return None::create();
        }

        $exitCode = $this->docker->inspectContainer($containerId)->state->endedExitCode();

        return $exitCode->map(fn (int $code) => $this->exitWithCode($containerId, $code));
    }

    /**
     * Stops the session's container, and the container of a turn still starting, when it has them.
     */
    public function stop(AgentSession $session): void
    {
        $starting = Option::fromValue($session->liveTurn)->filter(self::isStarting(...));

        if ($starting->isDefined()) {
            $this->stopRunning($session, $this->ownedContainerOf($starting->get()));
        }

        if ($session->container_id !== null) {
            $this->docker->stopContainer($session->container_id);
        }
    }

    /**
     * Kills the turn's container at once; a turn that started none has no run to end.
     */
    public function endRun(SessionTurn $turn): void
    {
        $this->locks->within($turn->session_id, fn () => $this->killOwnedTurn($turn));
    }

    private function killOwnedTurn(SessionTurn $turn): void
    {
        $found = $this->ownedContainerOf($turn);

        if (self::isRunning($found)) {
            $this->locks->assertHeld($turn->session_id);
            $this->docker->killContainer($found->get()->id);
        }
    }

    /**
     * @param  Option<ContainerInspection>  $found
     */
    private function stopRunning(AgentSession $session, Option $found): void
    {
        if (self::isRunning($found)) {
            $this->locks->assertHeld($session->id);
            $this->docker->stopContainer($found->get()->id);
        }
    }

    /**
     * The turn's container, found by its id or name, when its labels say it belongs to the turn.
     *
     * @return Option<ContainerInspection>
     */
    private function ownedContainerOf(SessionTurn $turn): Option
    {
        $found = $this->docker->findContainer($turn->container_id ?? $turn->container_name);

        return Option::fromValue($found)->filter(fn (ContainerInspection $container) => AgentContainerLabel::belongsToTurn($container, $turn));
    }

    private function exitWithCode(string $containerId, int $code): RunExit
    {
        $isClean = $code === 0;

        if ($isClean) {
            return RunExit::clean();
        }

        $output = $this->docker->containerLogs($containerId);

        return RunExit::failed(self::lastLineOf($output));
    }

    /**
     * The last line the driver printed, the one that says why it stopped; a driver that printed nothing gets the exit.
     */
    private static function lastLineOf(string $output): string
    {
        $lines = array_values(array_filter(array_map(trim(...), explode("\n", $output)), self::isFilledLine(...)));

        $isSilent = $lines === [];

        if ($isSilent) {
            return 'The agent stopped without saying why.';
        }

        return $lines[count($lines) - 1];
    }

    /**
     * Whether the container was found and still runs.
     *
     * @param  Option<ContainerInspection>  $found
     */
    private static function isRunning(Option $found): bool
    {
        return $found->isDefined() && $found->get()->isRunning();
    }

    private static function isFilledLine(string $line): bool
    {
        return $line !== '';
    }

    /**
     * Whether the turn claimed preparation but has yet to confirm starting.
     */
    private static function isStarting(SessionTurn $turn): bool
    {
        return $turn->launch_claimed_at !== null && $turn->status === SessionTurnStatus::Reserved;
    }
}
