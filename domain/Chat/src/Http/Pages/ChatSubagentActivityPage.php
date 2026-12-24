<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\SubagentActivityData;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;
use Domain\Chat\Http\Requests\ChatSubagentActivityRequest;
use Domain\Chat\Http\Resolvers\SubagentActivityResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The activity tab of a subagent beside its chat.
 */
#[ChildScreen(
    'activity',
    'chats.subagents.activity',
    'chat.frontend.reader.subagent_reader.activity',
    Icon::Activity,
    30,
)]
#[PageRequest(ChatSubagentActivityRequest::class)]
final class ChatSubagentActivityPage extends ChatSubagentTabPageLayout
{
    #[Hidden, FromContainer(SubagentActivityResolver::class)]
    public SubagentActivityResolver $activities;

    /**
     * What the subagent did, the newest first.
     *
     * @var LiveProp|list<SubagentActivityData>
     */
    #[Computed, DataCollectionOf(SubagentActivityData::class)]
    #[TypeScriptType('list<'.SubagentActivityData::class.'>')]
    public LiveProp|array $subagentActivity {
        get => $this->liveOfSubagent($this->activities->resolve(...));
    }
}
