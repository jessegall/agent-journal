<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Contracts\LivePageProps;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Projects\ProjectDialogProps;
use App\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that connects a folder of the machine the journal runs on: the owner picks the folder, the journal finds it
 * on the machine and the owner confirms the path, as in the Add project dialog.
 */
#[TypeScript]
final class MachineFolderPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/MachineFolder';

    public string $commandChoice;

    public function __construct(
        #[Hidden, FromContainer(ProjectDialogProps::class)]
        public readonly ProjectDialogProps $dialog,
    ) {
        $this->commandChoice = 'cli';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Choose a folder';
    }

    protected function line(): string
    {
        return 'Select the folder your project is in.';
    }

    protected function back(): SetupActionData
    {
        return new SetupActionData('Back', 'back');
    }

    /**
     * Choosing opens the page's own folder picker, so the button makes no choice.
     */
    protected function primary(): SetupActionData
    {
        return new SetupActionData('Choose a folder', null);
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
