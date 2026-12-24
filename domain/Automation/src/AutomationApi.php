<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\Commands\ResumeAutomationRun\ResumeAutomationRunCommand;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\WorkAllowanceReader;
use Override;

/**
 * The reads of the automations and their runs for other domains.
 */
final readonly class AutomationApi implements Contracts\AutomationApi, DomainApi
{
    /**
     * @use AccessesResources<Automation, AutomationResource, AutomationFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands, private WorkAllowanceReader $allowances) {}

    #[Override]
    public function resumeRun(string $runId, int $version, RunOrigin $origin): void
    {
        $this->commands->dispatch(new ResumeAutomationRunCommand($runId, $version, $origin));
    }

    #[Override]
    public function runIsWaiting(string $runId, int $version): bool
    {
        return AutomationRun::findById($runId)->filter(
            static fn (AutomationRun $run): bool => $run->status->is(RunStatus::Waiting) && $run->version === $version,
        )->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowancesOf(string $actorId): array
    {
        return $this->allowances->of($actorId);
    }

    /**
     * Every automation; the hidden ones of the drafts are left out.
     *
     * @return ModelQuery<Automation>
     */
    private function records(): ModelQuery
    {
        return Automation::offeredQuery();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): AutomationFilters
    {
        return AutomationFilters::all();
    }
}
