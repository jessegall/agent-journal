<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Setups\SetupRegistry;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Illuminate\Http\Request;
use Inertia\LiveProp;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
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
    #[Hidden, FromContainer(Request::class)]
    public Request $request;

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

    public string $commandLine = "Run this in your project's folder:";

    public string $showLabel = 'Show';

    public string $copyLabel = 'Copy';

    public string $copiedLabel = 'Copied';

    public string $waitingLabel = 'Waiting for you to run the command';

    public string $bridgeNote = 'Turn on the system bridge in the installer to let the journal show your folders here.';

    public string $skipLabel = 'Skip';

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
        get => route('setup.connected');
    }

    /**
     * Where Back goes.
     */
    #[Computed]
    public string $backHref {
        get => route('setup.connect');
    }

    /**
     * Where Skip posts its skip of the welcome setup.
     */
    #[Computed]
    public string $skipHref {
        get => route('setups.update', SetupRegistry::WELCOME);
    }

    /**
     * The step under the domain's setup pages.
     */
    public function component(): string
    {
        return 'setups/LocalProject';
    }

    protected function title(): string
    {
        return 'Local project';
    }

    protected function line(): string
    {
        return 'Runs on your machine. Nothing is copied.';
    }

    protected function stage(): Option
    {
        return new Some(2);
    }

    protected function stageCount(): int
    {
        return 4;
    }

    protected function back(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Back']));
    }

    protected function isWide(): bool
    {
        return true;
    }

    // ----------[ Internals ]----------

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
