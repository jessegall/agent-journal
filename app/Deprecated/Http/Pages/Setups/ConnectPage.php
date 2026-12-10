<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups;

use App\Deprecated\Http\Layouts\Setups\SetupStepPageLayout;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectsDataResolver;
use App\Deprecated\Http\Pages\Setups\Data\SetupOptionData;
use App\Deprecated\Installation\Contracts\AppContext;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The welcome setup's step that asks where the project is: a GitHub repository, or a project on the owner's machine,
 * which a hosted journal reaches through a one-time command and a journal on the machine finds as a folder.
 *
 * @deprecated
 */
#[TypeScript]
final class ConnectPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/Connect';

    public const string ANOTHER_TITLE = 'Connect another project';

    public function __construct(
        #[Hidden, FromContainer(AppContext::class)]
        public readonly AppContext $installation,
        #[Hidden, FromContainer(ProjectsDataResolver::class)]
        public readonly ProjectsDataResolver $projects,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The step asks for another project once the journal has one.
     */
    protected function title(): string
    {
        if ($this->projects->resolve() !== []) {
            return self::ANOTHER_TITLE;
        }

        return 'Connect a project';
    }

    protected function line(): string
    {
        return 'Where is your project?';
    }

    protected function options(): array
    {
        if ($this->installation->isHosted()) {
            return self::hostedOptions();
        }

        return self::machineOptions();
    }

    /**
     * @return list<SetupOptionData>
     */
    private static function hostedOptions(): array
    {
        return [
            new SetupOptionData('repository', Icon::Github, 'GitHub repository', 'Cloned to the server.'),
            new SetupOptionData(
                'local',
                Icon::Laptop,
                'Local project',
                'Runs on your machine with your Claude Code or Codex.',
            ),
        ];
    }

    /**
     * @return list<SetupOptionData>
     */
    private static function machineOptions(): array
    {
        return [
            new SetupOptionData('repository', Icon::Github, 'GitHub repository', 'Cloned to this machine.'),
            new SetupOptionData('folder', Icon::Project, 'Folder on this machine', 'Use a folder that is already here.'),
        ];
    }
}
