<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\ArgumentReader;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonInterface;
use Override;
use SensitiveParameter;

/**
 * Which driver runs to read.
 *
 * @extends ResourceFilters<DriverRun>
 */
final readonly class DriverRunFilters extends ResourceFilters
{
    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestFirst());
    }

    /**
     * The runs placed on one execution host.
     */
    public static function atExecutionHost(string $host): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->where('execution_host', $host));
    }

    /**
     * The runs placed on one of the execution hosts.
     *
     * @param  list<string>  $hosts
     * @return self
     */
    public static function atExecutionHosts(array $hosts): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->whereIn('execution_host', $hosts));
    }

    /**
     * The runs of the actors.
     *
     * @param  string|list<string>  ...$actorIds
     * @return self
     */
    public static function byActors(string|array ...$actorIds): self
    {
        $ids = ArgumentReader::idsOf($actorIds);

        return self::all()->where(static fn (ModelQuery $query): ModelQuery => $query->forActors($ids));
    }

    /**
     * The runs that work for the subjects.
     *
     * @param  string|list<string>  ...$subjects
     * @return self
     */
    public static function bySubjects(string|array ...$subjects): self
    {
        return self::all()->forSubjects(...$subjects);
    }

    /**
     * The run the origin names, while its actor and its subject are those of the run.
     */
    public static function ofOrigin(RunOrigin $origin): self
    {
        return self::byActors($origin->actorId)->forSubjects($origin->subject)->only($origin->runId);
    }

    /**
     * The run that made the shell call: that of the saved tool request, or of the process, of the id.
     */
    public static function byShellCall(string $callId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->forShellCall($callId));
    }

    /**
     * The runs the token was made for, also when they ended: a command one started in the background reports with it later.
     */
    public static function byToken(#[SensitiveParameter] string $token): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->issuedToken($token));
    }

    /**
     * The newest run of each actor about each of the subjects, ended or not.
     *
     * @param  list<string>  $actorIds
     * @param  list<string>  $subjects
     * @return self
     */
    public static function newestOfEach(array $actorIds, array $subjects): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->newestOfEach($actorIds, $subjects),
        );
    }

    /**
     * The newest run of each actor, ended or not.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public static function newestOfActors(array $actorIds): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->newestOfActors($actorIds));
    }

    /**
     * The run, and those of its native agents.
     */
    public static function inHostRun(string $hostRunId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inHostRun($hostRunId));
    }

    /**
     * The open runs of native agents that sent no call since the time and have no tool running.
     */
    public static function observedQuietSince(CarbonInterface $since): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->observedQuietSince($since));
    }

    /**
     * The runs that were cut off and still have to go on, the one cut off first at the front.
     */
    public static function toGoOn(): self
    {
        return self::all()
            ->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->toGoOn())
            ->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest('id'));
    }

    /**
     * Keeps the runs that work for the subjects.
     *
     * @param  string|list<string>  ...$subjects
     * @return self
     */
    public function forSubjects(string|array ...$subjects): self
    {
        $named = ArgumentReader::idsOf($subjects);

        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withSubjects($named));
    }

    /**
     * Keeps the runs in the middle of a turn; a terminal that is open between turns is in none.
     */
    public function inTurn(): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inTurn());
    }

    /**
     * Keeps the runs that were open at some moment between the two times. One that ended was last changed at its end or
     * later.
     */
    public function openBetween(CarbonInterface $start, CarbonInterface $end): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->openBetween($start, $end));
    }

    /**
     * Keeps the runs that have not ended.
     */
    public function open(): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->notEnded());
    }

    /**
     * Keeps the runs that ended.
     */
    public function ended(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->ended());
    }

    /**
     * Keeps the runs that changed a file, as far as the journal still keeps the change.
     */
    public function withFileChanges(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->has('fileChanges'));
    }

    /**
     * Keeps the newest run of each subject, while it is in the middle of a turn.
     */
    public function working(): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->working());
    }

    /**
     * Keeps the runs nobody requested to stop.
     */
    public function unstopped(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->notStopRequested());
    }

    /**
     * Keeps the runs in one of the folders.
     *
     * @param  list<string>  $folders
     * @return self
     */
    public function inFolders(array $folders): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->inFolders($folders));
    }

    /**
     * Keeps the runs in a terminal that began at the time or after it, the first one first.
     */
    public function startedInTerminalSince(CarbonInterface $since): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->inTerminalSince($since))
            ->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest('id'));
    }

    /**
     * Keeps the runs that hold a context whose driver reported how full it is.
     */
    public function reportingContext(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->holdingContext()->reportingContext());
    }

    /**
     * Keeps the runs whose driver reported at how many tokens the context is full.
     */
    public function reportingContextWindow(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->reportingContextWindow());
    }

    /**
     * Keeps the runs whose own agent uses a tool in the turn it is in.
     */
    public function usingTool(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->usingTool());
    }

    /**
     * Gives each run with the run whose container or terminal runs its programs.
     */
    public function withMachineRun(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with('hostRun'));
    }

    /**
     * Gives each run with whether its driver made a hook call, and when it was last active.
     */
    public function withActivity(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withActivity());
    }
}
