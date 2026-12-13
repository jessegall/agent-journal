<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Inertia\LiveProp;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's second stage: the command to run in the project's folder, which links it, after which the step
 * moves on by itself.
 */
#[TypeScript]
final class LocalProjectSetupPage extends SetupStepPageLayout
{
    /**
     * @var list<string>
     */
    #[Hidden]
    public array $stepLines = [
        "Agents run in your project's folder.",
        'They use your Claude Code or Codex login.',
        'Your machine must be on while they work.',
    ];

    /**
     * What the user should know before running the command, in order.
     *
     * @var ClosureLazy|list<string>
     */
    #[Computed]
    public ClosureLazy|array $steps {
        get => Lazy::closure(fn (): array => $this->stepLines);
    }

    public string $continueLabel = 'Continue';

    public string $commandLine = "Run this in your project's folder:";

    public string $showLabel = 'Show';

    public string $copyLabel = 'Copy';

    public string $copiedLabel = 'Copied';

    public string $waitingLabel = 'Waiting for you to run the command';

    public string $bridgeNote = 'Turn on the system bridge in the installer to let the journal show your folders here.';

    public string $expiresLabel = 'Expires at';

    /**
     * The command that links the folder it runs in.
     */
    #[Computed]
    public string $command {
        get => $this->commandOf($this->project());
    }

    /**
     * When the command stops working, as an ISO 8601 time the page shows on the viewer's own clock.
     */
    #[Computed]
    public string $expiresAt {
        get => $this->expiryOf($this->project());
    }

    /**
     * Whether the folder is linked, reloaded when a project changes, so the step moves on once it is.
     */
    #[Computed]
    public LiveProp|bool $isLinked {
        get => DataResolver::liveReadOf($this->isProjectLinked(...), [ProjectEvent::class]);
    }

    /**
     * Where the step moves on to once the folder is linked.
     */
    #[Computed]
    public string $nextHref {
        get => $this->stageAfter();
    }

    /**
     * The step under the domain's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/LocalProject';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return 'Local project';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return 'Runs on your machine. Nothing is copied.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isWide(): bool
    {
        return true;
    }

    /**
     * The project the setup is connecting.
     */
    private function project(): Project
    {
        $setupProject = SetupProjectData::fromSession($this->request->session());
        $projectId = $setupProject->map(static fn (SetupProjectData $kept): string => $kept->projectId)->getOrElse('');

        return Project::query()->findOrFail($projectId);
    }

    /**
     * Whether the setup's project's folder is linked.
     */
    private function isProjectLinked(): bool
    {
        return $this->isLinked($this->project());
    }

    /**
     * Whether the project's folder is linked.
     */
    private function isLinked(Project $project): bool
    {
        return $project->isLinked();
    }

    /**
     * The project's link line; empty once no code waits.
     */
    private function commandOf(Project $project): string
    {
        return $project->linkCommandLine()->getOrElse('');
    }

    /**
     * When the project's link code stops working; empty once no code waits.
     */
    private function expiryOf(Project $project): string
    {
        return $project->linkCodeExpiry()->getOrElse('');
    }
}
