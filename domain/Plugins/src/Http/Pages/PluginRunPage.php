<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Events\ProcessLineEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\FindingAgentData;
use Domain\Plugins\Data\FindingOverviewData;
use Domain\Plugins\Data\OpenedFindingFileData;
use Domain\Plugins\Data\PluginRunPageData;
use Domain\Plugins\Data\PluginRunReviewData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Events\PluginRunEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Pages\Concerns\HasPluginSteps;
use Domain\Plugins\Http\Requests\PluginCheckRunRequest;
use Domain\Plugins\Http\Requests\PluginCheckShowRequest;
use Domain\Plugins\Http\Support\FindingAgentReader;
use Domain\Plugins\Http\Support\FindingOverviewReader;
use Domain\Plugins\Http\Support\PluginRunReader;
use Domain\Plugins\Http\Support\PluginRunReviewReader;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\GivenFindingReader;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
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
 * What a check of a plugin found on a project, counted by rule and folder or by file, with how the check stands. While it
 * goes on, the findings are those of the check before it.
 */
#[TypeScript]
#[Policy(PluginCheckRun::class, Authorize::Read)]
#[Route('/plugins/{plugin}/checks/{run}', 'plugins.checks.show')]
#[PageRequest(PluginCheckShowRequest::class)]
final class PluginRunPage extends PluginsPageLayout
{
    use HasPluginSteps;

    #[Hidden, FromContainer(PluginCheckRunRequest::class)]
    public PluginCheckRunRequest $request;

    #[Hidden, FromContainer(PluginRunReader::class)]
    public PluginRunReader $runs;

    #[Hidden, FromContainer(FindingOverviewReader::class)]
    public FindingOverviewReader $overview;

    #[Hidden, FromContainer(PluginRunReviewReader::class)]
    public PluginRunReviewReader $reviews;

    #[Hidden, FromContainer(FindingAgentReader::class)]
    public FindingAgentReader $agentReader;

    #[Hidden, FromContainer(ProjectsApi::class)]
    public ProjectsApi $projects;

    /**
     * The run as it stands now, with its place while it waits in the line of processes.
     */
    #[Computed]
    public LiveProp|PluginRunPageData $run {
        get => DataResolver::liveReadInRecord(
            fn (): PluginRunPageData => $this->runs->read($this->request->record()),
            [PluginEvent::class, ProcessLineEvent::class],
            $this->request->place(),
        );
    }

    /**
     * What it found, narrowed by the address; null before any check of the project came to a result.
     */
    #[Computed]
    public LiveProp|FindingOverviewData|null $findings {
        get => DataResolver::liveReadInRecord(
            fn (): Option => $this->overview->read($this->request->record()),
            [PluginRunEvent::class],
            RecordReference::to(PluginCheckRun::class, $this->request->recordId()),
        );
    }

    /**
     * The last review of the run by an agent, apart from its findings; null when it has none.
     */
    #[Computed]
    public LiveProp|PluginRunReviewData|null $review {
        get => DataResolver::liveReadInRecord(
            fn (): Option => $this->reviews->read($this->request->record()),
            [PluginRunEvent::class],
            RecordReference::to(PluginCheckRun::class, $this->request->recordId()),
        );
    }

    /**
     * The findings of the file that is opened in the list of files.
     */
    #[Computed]
    public OptionalProp|OpenedFindingFileData|null $opened {
        get => Inertia::optional(
            fn (): mixed => Option::plainValueOf($this->overview->openedFile($this->request->record())),
        );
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
        return 'plugins/Run';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->projects->findById($this->request->record()->project_id)
            ->map(static fn (ProjectContract $project): string => $project->name)
            ->getOrElse(__('plugins.run.title'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return $this->stepsTo($this->request->plugin());
    }
}
