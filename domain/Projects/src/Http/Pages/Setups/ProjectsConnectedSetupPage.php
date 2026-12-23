<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Http\Requests\SetupConnectedRequest;
use Domain\Projects\Models\Project;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's third stage: the projects connected so far, with the way to another one or on.
 */
#[TypeScript]
#[Route('/setup/connected', 'setup.connected', [RecordSetupStep::class])]
#[PageRequest(SetupConnectedRequest::class)]
final class ProjectsConnectedSetupPage extends SetupStepPageLayout
{
    #[Computed]
    public ClosureLazy|string $anotherLabel {
        get => Lazy::closure(fn (): string => __('projects.pages.setups.connected.another_label'));
    }

    /**
     * The names of the connected projects.
     *
     * @var ClosureLazy|list<string>
     */
    #[Computed]
    public ClosureLazy|array $projectNames {
        get => Lazy::closure($this->namesOfProjects(...));
    }

    /**
     * Where Connect another project goes.
     */
    #[Computed]
    public ClosureLazy|NextStepData $anotherStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at(route('setup.connect')));
    }

    /**
     * Where Continue goes: the accounts step.
     */
    #[Computed]
    public ClosureLazy|NextStepData $nextStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at($this->stageAfter()));
    }

    /**
     * The step under the domain's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Connected';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('projects.pages.setups.connected.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('projects.pages.setups.connected.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('projects.pages.setups.connected.primary.label')]));
    }

    /**
     * The names of every project, newest last.
     *
     * @return list<string>
     */
    private function namesOfProjects(): array
    {
        return Project::query()->newestNumberFirst()->get()->reverse()->pluck('name')->values()->all();
    }
}
