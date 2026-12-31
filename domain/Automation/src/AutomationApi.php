<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\FailAutomationRun\FailAutomationRunCommand;
use Domain\Automation\Commands\ResumeAutomationRun\ResumeAutomationRunCommand;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Resources\AutomationRunResource;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;

/**
 * The reads of the automations and their runs for other domains.
 */
#[Scoped]
final readonly class AutomationApi implements Contracts\AutomationApi
{
    /**
     * @use AccessesResources<Automation, AutomationResource, AutomationFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createCheck(
        string $title,
        string $place,
        string $target,
        string $command,
        int $everyMinutes,
        string $actionKey,
        array $input,
        Limit $limit,
    ): AutomationContract {
        $trigger = CheckTriggerData::from([
            'target' => $target,
            'command' => $command,
            'everyMinutes' => $everyMinutes,
        ]);

        $action = ChosenActionData::from([
            'key' => $actionKey,
            'input' => $input,
        ]);

        $data = CreateAutomationData::new($title, $place, $trigger, $action, $limit);

        return $this->commands->dispatch(new CreateAutomationCommand($data, isCheck: true));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(string $automationId): void
    {
        $this->commands->dispatch(new DeleteAutomationCommand($automationId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resumeRun(string $runId, int $version, RunOrigin $origin): void
    {
        $this->commands->dispatch(new ResumeAutomationRunCommand($runId, $version, $origin));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function expireRun(string $runId, int $version): void
    {
        $reason = __('automation.run.actor_did_not_start');
        $attempt = new Some($version);

        $this->commands->dispatch(new FailAutomationRunCommand($runId, $reason, $attempt));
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
