<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use Domain\Automation;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\CheckDisplayData;
use Domain\Automation\Data\ReachReview;
use Illuminate\Container\Attributes\Bind;

/**
 * The automations and their runs as other domains look them up.
 *
 * @extends ResourceApi<AutomationContract, AutomationFilters>
 */
#[Bind(Automation\AutomationApi::class)]
interface AutomationApi extends ResourceApi
{
    /** Continues a pending action from the live turn of its assigned actor. */
    public function resumeRun(string $runId, int $version, RunOrigin $origin): void;

    /** Whether the same attempt is still waiting for its work. */
    public function runIsWaiting(string $runId, int $version): bool;

    /**
     * The runs whose home and reach the viewer may read, by their id.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $runIds
     * @return array<string, AutomationRunContract>
     */
    public function runsOfIds(Actor $viewer, array $runIds): array;

    /**
     * Every action an automation can do, by its key.
     *
     * @return array<string, ActionDescriptionData>
     */
    public function actions(): array;

    /**
     * The form inputs of actions with their own fields, by action key.
     *
     * @return array<string, array{fields: list<CreationFieldData>, required: list<string>}>
     */
    public function actionFields(): array;

    /**
     * The labels of the event triggers supplied by enabled domains, by key.
     *
     * @return array<string, string>
     */
    public function eventTriggers(): array;

    /**
     * The decisions available for the blocked automations visible to the viewer, by automation id.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return array<string, ReachReview>
     */
    public function reviewsFor(Actor $viewer, array $ids): array;

    /**
     * The readable check results for the selected automations, by automation id.
     *
     * @param  list<string>  $ids
     * @return array<string, CheckDisplayData>
     */
    public function checksFor(Actor $viewer, array $ids): array;

    /** The folders the viewer can check from this home. @return list<CreationOptionData> */
    public function checkTargets(Actor $viewer, RecordReference $home): array;
}
