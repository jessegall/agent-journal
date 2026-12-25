<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\Commands\ResumeAutomationRun\ResumeAutomationRunCommand;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Resources\AutomationRunResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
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

    public function __construct(private CommandBus $commands) {}

    #[Override]
    public function resumeRun(string $runId, int $version, RunOrigin $origin): void
    {
        $this->commands->dispatch(new ResumeAutomationRunCommand($runId, $version, $origin));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findRuns(
        AutomationRunFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            AutomationRun::query(),
            static fn (AutomationRun $automationRun): AutomationRunResource => $automationRun->asResource(),
        );
    }

    /**
     * Every automation; the hidden ones of the drafts are left out.
     *
     * @return ModelQuery<Automation>
     */
    private function records(): ModelQuery
    {
        return Automation::query()->withGlobalScope(
            AutomationFilters::OFFERED,
            static function (ModelQuery $query): void {
                $query->scopes(['offered']);
            },
        );
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): AutomationFilters
    {
        return AutomationFilters::all();
    }
}
