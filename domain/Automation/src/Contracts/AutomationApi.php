<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation;
use Domain\Automation\AutomationFilters;
use Domain\Automation\AutomationRunFilters;
use Domain\Automation\Enums\Limit;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The automations and their runs as other domains look them up.
 *
 * @extends ResourceApi<AutomationContract, AutomationFilters>
 */
#[Scoped]
#[Bind(Automation\AutomationApi::class)]
interface AutomationApi extends ResourceApi
{
    /**
     * Makes an automation of who acts now that performs the action once its command passes, and reads it only.
     *
     * @param  string  $title
     * @param  string  $place  the record the automation reports in, as text
     * @param  string  $target  the record whose folder the command runs in, as text
     * @param  string  $command
     * @param  int  $everyMinutes
     * @param  string  $actionKey
     * @param  array<string, mixed>  $input  what the action takes
     * @param  Limit  $limit
     * @return AutomationContract
     */
    public function createCheck(
        string $title,
        string $place,
        string $target,
        string $command,
        int $everyMinutes,
        string $actionKey,
        array $input,
        Limit $limit,
    ): AutomationContract;

    /**
     * Deletes the automation and its runs.
     */
    public function delete(string $automationId): void;

    /**
     * Continues a pending action from the live turn of its assigned actor.
     */
    public function resumeRun(string $runId, int $version, RunOrigin $origin): void;

    /**
     * Fails the waiting attempt when its assigned actor has run out of time to start it.
     */
    public function expireRun(string $runId, int $version): void;

    /**
     * The runs of automations that fit the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  AutomationRunFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant AutomationRunContract> : ($format is Paginated ? LengthAwarePaginator<int, covariant AutomationRunContract> : TResult))
     */
    public function findRuns(
        AutomationRunFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;
}
