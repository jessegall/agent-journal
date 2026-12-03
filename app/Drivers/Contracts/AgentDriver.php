<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Docker\Contracts\DockerImage;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Dtos\RunExit;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;
use App\Sessions\Models\SessionTurn;
use PhpOption\Option;

/**
 * What an agent runs as, its driver: its Dockerfile holds only the driver's own steps, which go into the base agent
 * Dockerfile at its driver marker; it says how it runs one message with a model and an effort, and where
 * it reads its login.
 */
interface AgentDriver extends DockerImage
{
    /**
     * Where a run finds its account's folder, mounted read-only, for a login the driver reads beside its credentials.
     */
    public const string ACCOUNT_FOLDER = '/journal-account';

    /**
     * The driver's key, such as claude, which accounts and agents record it by.
     */
    public function key(): string;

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

    /**
     * The effort an agent starts at when none is chosen.
     */
    public function defaultEffort(): string;

    /**
     * The command line that runs the driver on the run's message, with its model and effort.
     *
     * @return list<string>
     */
    public function command(AgentRun $run): array;

    /**
     * Where in the container the driver reads its account's login, which the account's own file is mounted over.
     */
    public function credentialsFile(): string;

    /**
     * Where in the container the driver finds its skills, one folder per skill holding its SKILL.md.
     */
    public function skillsFolder(): string;

    /**
     * Whether the driver's hooks report a skill it loaded whole, so its agent can be asked to read skills.
     */
    public function reportsSkillReads(): bool;

    /**
     * Starts the turn's run, once, and gives the run's id: a run an earlier try left for this very turn is taken over,
     * never started twice.
     *
     * @throws StartRefused when what holds the turn's place belongs to something else
     */
    public function start(AgentSession $session, SessionTurn $turn): string;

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
