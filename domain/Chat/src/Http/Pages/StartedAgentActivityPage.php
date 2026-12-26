<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\StartedAgentActivityData;
use Domain\Chat\Http\Layouts\StartedAgentTabPageLayout;
use Domain\Chat\Http\Requests\StartedAgentActivityRequest;
use Domain\Chat\Http\Resolvers\StartedAgentActivityResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The activity tab of a child agent beside its chat.
 */
#[ChildScreen(
    'activity',
    'chats.subagents.activity',
    'chat.frontend.reader.started_agent_reader.activity',
    Icon::Activity,
    30,
)]
#[PageRequest(StartedAgentActivityRequest::class)]
final class StartedAgentActivityPage extends StartedAgentTabPageLayout
{
    #[Hidden, FromContainer(StartedAgentActivityResolver::class)]
    public StartedAgentActivityResolver $activities;

    /**
     * What the child agent did, the newest first.
     *
     * @var LiveProp|list<StartedAgentActivityData>
     */
    #[Computed, DataCollectionOf(StartedAgentActivityData::class)]
    #[TypeScriptType('list<'.StartedAgentActivityData::class.'>')]
    public LiveProp|array $childActivity {
        get => $this->liveOfChild($this->activities->resolve(...));
    }
}
