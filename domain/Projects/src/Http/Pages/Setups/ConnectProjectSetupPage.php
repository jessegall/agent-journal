<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Setups\SetupRegistry;
use App\Http\Enums\Icon;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Models\Project;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's first stage: where the project is, a GitHub repository or a folder on this machine.
 */
#[TypeScript]
final class ConnectProjectSetupPage extends SetupStepPageLayout
{
    public string $skipLabel = 'Skip';

    /**
     * Where Skip posts its skip of the welcome setup.
     */
    #[Computed]
    public string $skipHref {
        get => route('setups.update', SetupRegistry::WELCOME);
    }

    /**
     * Where the folder card is sent to make the project and its command.
     */
    #[Computed]
    public string $localHref {
        get => route('setup.local.store');
    }

    /**
     * Where the GitHub card goes until the setup connects a repository itself.
     */
    #[Computed]
    public string $githubHref {
        get => route('projects.index');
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
        return Project::query()->exists() ? 'Connect another project' : 'Connect a project';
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
            new SetupOptionData('github', Icon::Github, 'GitHub repository', 'Cloned to this machine.'),
            new SetupOptionData('local', Icon::Project, 'Folder on this machine', 'Use a folder that is already here.'),
        ];
    }
}
