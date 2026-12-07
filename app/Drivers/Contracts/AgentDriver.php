<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandRefusal;
use App\Drivers\DriverKey;
use App\Drivers\Dtos\RunExit;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;
use App\Drivers\Enums\WorkAdmission;
use App\Sessions\Models\SessionTurn;
use PhpOption\Option;

/**
 * What an agent runs as, its driver: its Dockerfile holds only the driver's own steps, which go into the base agent
 * Dockerfile at its driver marker; it says how it runs one message with a model and an effort, and where
 * it reads its login.
 */
interface AgentDriver
{
    /**
     * The driver's key, such as claude, which accounts and agents record it by.
     */
    public function key(): DriverKey;

    /**
     * The driver's name as the owner reads it.
     */
    public function label(): string;

    /**
     * The address of the driver's mark, its product's own logo.
     */
    public function markUrl(): string;

    /**
     * How the mark is drawn.
     */
    public function markTone(): MarkTone;

    /**
     * The ways an account of this driver signs in, in the order the add-account dialog offers them.
     *
     * @return list<SignInProtocol>
     */
    public function signInProtocols(): array;

    /**
     * Which way the driver's sign-in code travels.
     */
    public function signInCode(): SignInCodeDirection;

    /**
     * The models an agent of this driver may run on, cheapest first.
     *
     * @return list<string>
     */
    public function models(): array;

    /**
     * The efforts an agent of this driver may run at, least first.
     *
     * @return list<string>
     */
    public function efforts(): array;

    /** Refuses a model the driver does not offer. */
    public function assertOffersModel(string $model): void;

    /** Refuses an effort the driver does not offer. */
    public function assertOffersEffort(string $effort): void;

    /**
     * The effort an agent starts at when none is chosen.
     */
    public function defaultEffort(): string;

    /**
     * Whether the driver's hooks report a skill it loaded whole, so its agent can be asked to read skills.
     */
    public function reportsSkillReads(): bool;

    /**
     * Refuses when the journal may not start an agent of this driver itself.
     *
     * @throws CommandRefusal
     */
    public function assertStartableByJournal(): void;

    /**
     * Refuses when the journal may not change the driver, model or effort of this driver's sessions.
     *
     * @throws CommandRefusal
     */
    public function assertChangeableByJournal(): void;

    /**
     * How work for a session of this driver is admitted: run by the journal, or held for its terminal.
     */
    public function workAdmission(): WorkAdmission;

    /**
     * Starts the turn's run, once, and gives the run's id: a run an earlier try left for this very turn is taken over,
     * never started twice.
     *
     * @throws StartRefused when what holds the turn's place belongs to something else
     */
    public function start(AgentSession $session, SessionTurn $turn, AgentContainerAccess $access): string;

    /**
     * A digest of everything the turn's container would start with, so an unchanged start is recognised.
     */
    public function startDigest(AgentSession $session, SessionTurn $turn): string;

    /**
     * How the turn's run ended; none while it still runs.
     *
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurn $turn): Option;

    /**
     * Stops the session's run that still goes; a session with none is left as it is.
     */
    public function stop(AgentSession $session): void;

    /**
     * Ends the turn's run at once, without waiting for it to finish its step; a run already gone stays gone.
     */
    public function endRun(SessionTurn $turn): void;
}
