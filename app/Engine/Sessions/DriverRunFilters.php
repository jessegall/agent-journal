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
    public static function about(string|array ...$subjects): self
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
     * The runs that have not ended.
     */
    public static function open(): self
    {
        return self::all()->unended();
    }

    /**
     * The runs in the middle of a turn; a terminal that is open between turns is in none.
     */
    public static function inTurn(): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inTurn());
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
     * Keeps the runs that have not ended.
     */
    public function unended(): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->notEnded());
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
        return $this->where(
            static fn (ModelQuery $query): ModelQuery => $query->holdingContext()->reportingContext(),
        );
    }

    /**
     * Keeps the runs whose driver reported at how many tokens the context is full.
     */
    public function reportingContextWindow(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->reportingContextWindow());
    }
}
