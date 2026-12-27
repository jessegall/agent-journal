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
use Domain\Plans\Http\Requests\ChatPlanShowRequest;
use Domain\Plans\Http\Resolvers\PlanPhasesResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a plan docked in it read in the panel beside it, with its phases.
 */
#[TypeScript]
#[SharedTab(ChatPlansPage::class)]
#[PageRequest(ChatPlanShowRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatPlanPanel')]
#[ChildAddress('plans/{record}', 'chats.plans.show')]
final class ChatPlanPage extends ChatRecordPanelPageLayout
{
    /**
     * The plan's phases with their tasks, read again as the plan or one of its tasks changes.
     */
    #[Computed]
    public LiveProp|PlanPhasesData $phases {
        get => DataResolver::liveReadWithLateEvents($this->planPhases->resolve(...), $this->recordEvents(...));
    }

    #[Hidden, FromContainer(PlanPhasesResolver::class)]
    public PlanPhasesResolver $planPhases;
}
