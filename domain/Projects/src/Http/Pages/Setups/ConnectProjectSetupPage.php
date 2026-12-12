<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Setups\SetupRegistry;
use App\Http\Enums\Icon;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Models\Project;
use Illuminate\Routing\Router;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's first stage: where the project is, a GitHub repository or a folder on this machine.
 */
#[TypeScript]
final class ConnectProjectSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(Router::class)]
    public Router $router;

    public string $skipLabel = 'Skip';

    /**
     * Where Skip posts its skip of the welcome setup.
     */
    #[Computed]
    public string $skipHref {
        get => route('setups.update', SetupRegistry::WELCOME);
    }

    /**
     * Where the folder card goes: the step that chooses the folder.
     */
    #[Computed]
    public string $localHref {
        get => route('setup.folder');
    }

    /**
     * Where the GitHub card goes: the GitHub step while it is served, the projects otherwise.
     */
    #[Computed]
    public string $githubHref {
        get => $this->githubStepHref();
    }

    /**
     * The step under the domain's setup pages.
     */
    public function component(): string
    {
        return 'setups/Connect';
    }

    protected function title(): string
    {
        if (Project::query()->exists()) {
            return 'Connect another project';
        }

        return 'Connect a project';
    }

    protected function line(): string
    {
        return 'Where is your project?';
    }

    protected function stage(): Option
    {
        return new Some(1);
    }

    protected function stageCount(): int
    {
        return 4;
    }

    protected function options(): array
    {
        return [
            SetupOptionData::from([
                'choice' => 'github',
                'icon' => Icon::Github,
                'title' => 'GitHub repository',
                'line' => 'Cloned to this machine.',
            ]),
            SetupOptionData::from([
                'choice' => 'local',
                'icon' => Icon::Project,
                'title' => 'Folder on this machine',
                'line' => 'Use a folder that is already here.',
            ]),
        ];
    }

    // ----------[ Internals ]----------

    /**
     * The GitHub step while it is served, the projects otherwise.
     */
    private function githubStepHref(): string
    {
        if ($this->router->has('setup.github')) {
            return route('setup.github');
        }

        return route('projects.index');
    }
}
