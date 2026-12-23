<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\Scoped;
use App\Http\Scopes\RecordValue;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Requests\PlanTasksRequest;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Models\Task;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks of the plan the route names, in the tasks list.
 */
#[TypeScript]
#[Route('/plans/{plan}/tasks', 'plans.tasks')]
#[Scoped(Task::class, 'whereKey', new RecordValue(PlanRequest::class, 'taskIds'))]
#[PageRequest(PlanTasksRequest::class)]
final class PlanTasksPage extends TasksPageLayout
{
    #[Hidden, FromContainer(PlanRequest::class)]
    public PlanRequest $request;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        $plan = $this->request->record();

        return [
            BreadcrumbData::to(__('plans.title'), route('plans.index')),
            BreadcrumbData::to($plan->title, route('plans.show', $plan->id)),
        ];
    }
}
