<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Domain\Plans\Data\PlanPhasesData;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Http\Requests\ChatPlanShowRequest;
use Domain\Plans\Http\Resolvers\PlanPhasesResolver;
use Domain\Tasks\Events\TaskEvent;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a plan docked in it read in the panel beside it, with its phases.
 */
#[TypeScript]
#[SharedTab(ChatPlansPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatPlanPanel')]
#[ChildAddress('plans/{record}', 'chats.plans.show')]
#[PageRequest(ChatPlanShowRequest::class)]
final class ChatPlanPage extends ChatRecordPanelPageLayout
{
    /**
     * The plan's phases with their tasks, read again after each event of a plan or a task.
     */
    #[DataResolver(PlanPhasesResolver::class, reloadSignals: [PlanEvent::class, TaskEvent::class])]
    public LiveProp|PlanPhasesData $phases;
}
