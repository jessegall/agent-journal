<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Inertia\LiveProp;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's second stage: the command to run in the project's folder, which links it, after which the step
 * moves on by itself.
 */
#[TypeScript]
#[Route('/setup/local', 'setup.connect.local', [RecordSetupStep::class])]
final class LocalProjectSetupPage extends SetupStepPageLayout
{
    /**
     * What the user should know before running the command, in order.
     *
     * @var ClosureLazy|list<string>
     */
    #[Computed]
    public ClosureLazy|array $steps {
        get => Lazy::closure(static fn (): array => [
            __('projects.pages.setups.local.step_lines.agents_run_in'),
            __('projects.pages.setups.local.step_lines.they_use_your'),
            __('projects.pages.setups.local.step_lines.your_machine_must'),
        ]);
    }

    #[Computed]
    public string $continueLabel {
        get => __('projects.pages.setups.local.continue_label');
    }

    #[Computed]
    public string $commandLine {
        get => __('projects.pages.setups.local.command_line');
    }

    #[Computed]
    public string $showLabel {
        get => __('projects.pages.setups.local.show_label');
    }

    #[Computed]
    public string $copyLabel {
        get => __('projects.pages.setups.local.copy_label');
    }

    #[Computed]
    public string $copiedLabel {
        get => __('projects.pages.setups.local.copied_label');
    }

    #[Computed]
    public string $waitingLabel {
        get => __('projects.pages.setups.local.waiting_label');
    }

    #[Computed]
    public string $bridgeNote {
        get => __('projects.pages.setups.local.bridge_note');
    }

    #[Computed]
    public string $expiresLabel {
        get => __('projects.pages.setups.local.expires_label');
    }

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
        return __('projects.pages.setups.local.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('projects.pages.setups.local.line');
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
