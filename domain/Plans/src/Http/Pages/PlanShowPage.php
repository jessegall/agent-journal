<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plans\Data\PlanPhasesData;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Http\Layouts\PlansPageLayout;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Requests\PlanShowRequest;
use Domain\Plans\Http\Resolvers\PlanPhasesResolver;
use Domain\Tasks\Events\TaskEvent;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plan beside the list, with its progress by phase and each phase with its goal and tasks. Opening it changes
 * nothing.
 */
#[TypeScript]
#[Route('/plans/{plan}', 'plans.show')]
#[PageRequest(PlanShowRequest::class)]
final class PlanShowPage extends PlansPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(PlanRequest::class)]
    public PlanRequest $request;

    #[RecordReader(PlanRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The plan's phases with their tasks, read again after each event of a plan or a task.
     */
    #[DataResolver(PlanPhasesResolver::class, reloadSignals: [PlanEvent::class, TaskEvent::class])]
    public LiveProp|PlanPhasesData $phases;

    /**
     * The plan's own reader, with its phases in the main column.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/PlanReader');
    }
}
