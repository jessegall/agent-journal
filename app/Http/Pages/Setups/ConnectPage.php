<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Installation\Contracts\AppContext;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The welcome setup's step that asks where the project is: a GitHub repository, or a project on the owner's machine,
 * which a hosted journal reaches through a one-time command and a journal on the machine finds as a folder.
 */
#[TypeScript]
final class ConnectPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/Connect';

    public function __construct(
        #[Hidden, FromContainer(AppContext::class)]
        public readonly AppContext $installation,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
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
