<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plans\Data\PlanPhasesData;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Http\Layouts\PlansPageLayout;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Requests\PlanShowRequest;
use Domain\Plans\Http\Resolvers\PlanPhasesResolver;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plan beside the list, with its progress by phase and each phase with its goal and tasks. Opening it changes
 * nothing.
 */
#[TypeScript]
#[PageRequest(PlanShowRequest::class)]
#[Route('/plans/{plan}', 'plans.show')]
final class PlanShowPage extends PlansPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    /**
     * The path of the plan's own reader.
     */
    public const string READER = 'components/reader/PlanReader';

    #[Hidden, FromContainer(PlanRequest::class)]
    public PlanRequest $request;

    #[RecordReader(PlanRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The plan's phases with their tasks, read again as the plan or one of its tasks changes.
     */
    #[Computed]
    public LiveProp|PlanPhasesData $phases {
        get => DataResolver::liveReadWithLateEvents($this->planPhases->resolve(...), $this->phaseEvents(...));
    }

    #[Hidden, FromContainer(PlanPhasesResolver::class)]
    public PlanPhasesResolver $planPhases;

    /**
     * The plan's own reader, with its phases in the main column.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent(self::READER);
    }

    /**
     * The broadcasts of the plan and of each task it holds.
     *
     * @return list<string>
     */
    private function phaseEvents(): array
    {
        $taskIds = $this->request->record()->taskIds();
        $tasks = array_map(RecordReference::to(Task::class, ?), $taskIds);

        return [
            DataResolver::broadcastNameAt(PlanEvent::class, $this->planPhases->place()),
            ...DataResolver::broadcastNamesAt([TaskEvent::class], $tasks),
            ...$this->planPhases->factEvents(),
        ];
    }
}
