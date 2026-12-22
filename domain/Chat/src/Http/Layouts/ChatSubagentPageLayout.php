<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\KeptValue;
use App\Http\Screens\Data\ChildScreenTabData;
use Closure;
use Domain\Chat\Data\ChatSubagentData;
use Domain\Chat\Data\SubagentCallData;
use Domain\Chat\Http\Pages\ChatSubagentOverviewPage;
use Domain\Chat\Http\Pages\ChatSubagentPage;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Http\Resolvers\ChatSubagentDataResolver;
use Domain\Chat\Http\Resolvers\SubagentCallResolver;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The open subagent: its head and the links to its tabs, which stay while the viewer goes from tab to tab. Each tab page
 * adds only its own data.
 */
abstract class ChatSubagentPageLayout extends ChatPanelPageLayout
{
    /**
     * The route values that name the chat and the subagent of it.
     */
    private const string INBOX = 'inbox';

    private const string RECORD = 'record';

    #[Hidden, FromContainer(ChatSubagentDataResolver::class)]
    public ChatSubagentDataResolver $subagents;

    #[Hidden, FromContainer(ChatSubagentRequest::class)]
    public ChatSubagentRequest $subagentRequest;

    #[Hidden, FromContainer(SubagentCallResolver::class)]
    public SubagentCallResolver $openedCall;

    /**
     * The head of the subagent, kept current as its agent's status changes.
     */
    #[Computed]
    #[KeptValue(self::INBOX, self::RECORD)]
    public LiveProp|ChatSubagentData $subagent {
        get => $this->liveOfSubagent($this->subagents->resolve(...));
    }

    /**
     * The links to the subagent's child pages.
     *
     * @var ClosureLazy|list<ChildScreenTabData>
     */
    #[KeptValue(self::INBOX, self::RECORD)]
    #[Computed, DataCollectionOf(ChildScreenTabData::class)]
    #[TypeScriptType('list<'.ChildScreenTabData::class.'>')]
    public ClosureLazy|array $subagentTabs {
        get => Lazy::closure($this->subagentTabLinks(...));
    }

    /**
     * The subagent tab open at this address.
     */
    #[Computed]
    public string $subagentTab {
        get => ChildScreen::of($this->tabPage())->key;
    }

    /**
     * What the opened line of the subagent's work stands for, on any tab that shows its work.
     *
     * @var OptionalProp|list<SubagentCallData>
     */
    #[Computed, DataCollectionOf(SubagentCallData::class)]
    public OptionalProp|array $subagentCalls {
        get => Inertia::optional($this->openedCall->resolve(...));
    }

    /**
     * The tab's page, with the overview shown at the subagent's own address.
     *
     * @return class-string<ChatSubagentTabPageLayout>
     */
    protected function tabPage(): string
    {
        return ChatSubagentOverviewPage::class;
    }

    /**
     * A prop about the subagent, read again whenever what it does changes, or one of the further event groups.
     *
     * @param  Closure  $read
     * @param  list<class-string>  $furtherSignals
     * @return LiveProp
     */
    final protected function liveOfSubagent(Closure $read, array $furtherSignals = []): LiveProp
    {
        return DataResolver::liveReadOf($read, [...$this->subagentSignals->all(), ...$furtherSignals]);
    }

    /** {@inheritDoc} */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return new Some(ChatSubagentPage::class);
    }

    /**
     * The visible tabs with their addresses for this subagent.
     *
     * @return list<ChildScreenTabData>
     */
    private function subagentTabLinks(): array
    {
        return $this->childScreens->tabsOf(ChatSubagentTabPageLayout::class, [
            self::INBOX => (string) $this->subagentRequest->route(self::INBOX),
            self::RECORD => $this->subagentRequest->recordId(),
        ]);
    }
}
