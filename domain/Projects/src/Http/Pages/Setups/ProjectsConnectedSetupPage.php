<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Setups\SetupRegistry;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use Domain\Projects\Models\Project;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's third stage: the projects connected so far, with the way to another one or on.
 */
#[TypeScript]
final class ProjectsConnectedSetupPage extends SetupStepPageLayout
{
    public string $anotherLabel = 'Connect another project';

    public string $skipLabel = 'Skip';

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
    public string $anotherHref {
        get => route('setup.connect');
    }

    /**
     * Where Continue goes: the accounts step.
     */
    #[Computed]
    public string $nextHref {
        get => route('setup.accounts');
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
        return 'setups/Connected';
    }

    protected function title(): string
    {
        return 'Project connected';
    }

    protected function line(): string
    {
        return 'Agents can now work on it.';
    }

    protected function stage(): Option
    {
        return new Some(3);
    }

    protected function stageCount(): int
    {
        return 4;
    }

    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Continue']));
    }

    // ----------[ Internals ]----------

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
