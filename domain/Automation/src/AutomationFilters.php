<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\Automation;
use Override;

/**
 * Which automations to read.
 *
 * @extends ResourceFilters<Automation>
 */
final readonly class AutomationFilters extends ResourceFilters
{
    /**
     * The name of the condition that leaves out the automations that only try a draft.
     */
    public const string OFFERED = 'offered';

    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->latest('number'));
    }

    /**
     * The automations these runs belong to, also one that only tries a draft.
     *
     * @param  list<string>  $runIds
     * @return self
     */
    public static function behindRuns(array $runIds): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->withoutGlobalScope(self::OFFERED)->behindRuns($runIds),
        );
    }

    /**
     * The automation behind the run, while this attempt of it still waits for its work; also one that only tries a draft.
     */
    public static function waitingOnRun(string $runId, int $version): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query
                ->withoutGlobalScope(self::OFFERED)
                ->waitingOnRun($runId, $version),
        );
    }

    /**
     * Keeps the automations that stand in the record.
     */
    public function in(RecordReference $place): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->in($place));
    }
}
