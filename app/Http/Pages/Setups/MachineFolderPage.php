<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Contracts\LivePageProps;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Projects\ProjectDialogProps;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that connects a folder of the machine the journal runs on: the owner picks the folder, the journal finds it
 * on the machine and the owner confirms the path, as in the Add project dialog.
 */
#[TypeScript]
final class MachineFolderPage extends PageObject
{
    public const string COMPONENT = 'setups/MachineFolder';

    public string $title;

    public string $line;

    public string $backChoice;

    public string $repositoryChoice;

    public string $repositoryLabel;

    public string $commandChoice;

    public string $backLabel;

    public function __construct(
        #[Resolver(SetupCursorResolver::class)]
        public readonly SetupCursorData $cursor,
        #[Hidden, FromContainer(ProjectDialogProps::class)]
        public readonly ProjectDialogProps $dialog,
    ) {
        $this->title = 'Choose your project folder';
        $this->line = 'Pick the folder your agents should work in. The journal finds it on this machine and connects it.';
        $this->backChoice = 'back';
        $this->repositoryChoice = 'repository';
        $this->repositoryLabel = 'Start from a GitHub repository instead';
        $this->commandChoice = 'cli';
        $this->backLabel = 'Back';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title;
    }

    /**
     * The folder search the picker keeps current.
     *
     * @return array<string, mixed>
     */
    protected function extraProps(LivePageProps $live): array
    {
        return $this->dialog->folderSearch();
    }
}
