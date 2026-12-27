<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\FindingAgentData;
use Domain\Plugins\Data\FindingCodeData;
use Domain\Plugins\Data\FindingListData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Pages\Concerns\HasPluginSteps;
use Domain\Plugins\Http\Requests\PluginCheckRunRequest;
use Domain\Plugins\Http\Requests\PluginFindingsShowRequest;
use Domain\Plugins\Http\Support\FindingAgentReader;
use Domain\Plugins\Http\Support\FindingListReader;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\FindingTaskReader;
use Domain\Plugins\Support\GivenFindingReader;
use Inertia\DeferProp;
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
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The findings of a check one by one: the files they are in, the rule they are of with its repair, and each one in the
 * code of its file.
 */
#[TypeScript]
#[PageRequest(PluginFindingsShowRequest::class)]
#[Policy(PluginCheckRun::class, Authorize::Read)]
#[Route('/plugins/{plugin}/checks/{run}/findings', 'plugins.findings.index')]
final class PluginFindingsPage extends PluginsPageLayout
{
    use HasPluginSteps;

    #[Hidden, FromContainer(PluginCheckRunRequest::class)]
    public PluginCheckRunRequest $request;

    #[Hidden, FromContainer(FindingListReader::class)]
    public FindingListReader $reader;

    #[Hidden, FromContainer(FindingAgentReader::class)]
    public FindingAgentReader $agentReader;

    #[Hidden, FromContainer(FindingTaskReader::class)]
    public FindingTaskReader $tasks;

    /**
     * The findings the address names, with the open one.
     */
    #[Computed]
    public LiveProp|FindingListData $list {
        get => DataResolver::liveReadInRecord(
            fn (): FindingListData => $this->reader->read($this->request->record()),
            [PluginEvent::class],
            $this->request->place(),
        );
    }

    /**
     * The code of the open finding's file, read after the page shows as a container has to fetch it.
     */
    #[Computed]
    public DeferProp|FindingCodeData|null $code {
        get => Inertia::defer(fn (): mixed => Option::plainValueOf($this->reader->codeOf($this->request->record())));
    }

    /**
     * Whether the viewer may give findings to an agent.
     */
    #[Computed]
    public ClosureLazy|bool $canGive {
        get => Lazy::closure($this->canViewerGive(...));
    }

    /**
     * The most tasks findings are given as at once, one for each file.
     */
    #[Computed]
    public ClosureLazy|int $tasksLimit {
        get => Lazy::closure(static fn (): int => GivenFindingReader::TASKS_LIMIT);
    }

    /**
     * The agents findings can be given to, read when they are.
     *
     * @var OptionalProp|list<FindingAgentData>
     */
    #[Computed, DataCollectionOf(FindingAgentData::class)]
    public OptionalProp|array $agents {
        get => Inertia::optional($this->agentReader->read(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/Findings';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('plugins.findings.title');
    }

    /**
     * {@inheritDoc}
     *
     * @return list<BreadcrumbData>
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return $this->stepsTo($this->request->plugin());
    }

    /**
     * Whether the viewer is an owner of the journal and there are tasks to give the findings in.
     */
    private function canViewerGive(): bool
    {
        return $this->journalOwners->includes($this->viewer->actor()) && $this->tasks->writer()->isDefined();
    }
}
