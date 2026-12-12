<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Setups\SetupRegistry;
use App\Engine\SystemBridge\SystemBridge;
use App\Http\Attributes\DataResolver;
use App\Http\Enums\Icon;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects\Data\FolderListingData;
use Domain\Projects\Data\FolderMatchesData;
use Domain\Projects\Http\Resolvers\FolderListingResolver;
use Domain\Projects\Http\Resolvers\FolderMatchesResolver;
use Inertia\OptionalProp;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that chooses the project's folder on this machine: from the folder picker when the system bridge
 * is on, or by running one command in the folder.
 */
#[TypeScript]
final class FolderSetupPage extends SetupStepPageLayout
{
    /**
     * The card that opens the folder picker.
     */
    public const string PICKER = 'picker';

    /**
     * The card that shows the command to run in the folder.
     */
    public const string COMMAND = 'command';

    #[Hidden, FromContainer(SystemBridge::class)]
    public SystemBridge $bridge;

    public string $skipLabel = 'Skip';

    public string $bridgeNote = 'Turn on the system bridge in the installer to let the journal show your folders here.';

    public string $pickerTitle = 'Choose a folder';

    public string $searchLabel = 'Search folders';

    public string $loadingText = 'Loading folders';

    public string $emptyText = 'No folders inside';

    public string $noChosenText = 'No folder chosen yet';

    public string $selectLabel = 'Select';

    public string $cancelLabel = 'Cancel';

    public string $tryAgainLabel = 'Try again';

    /**
     * The folders in one folder of the machine, read only when the picker opens a folder.
     */
    #[DataResolver(FolderListingResolver::class)]
    public OptionalProp|FolderListingData $folderListing;

    /**
     * The folders whose names hold the words typed in the picker, read only when the picker searches.
     */
    #[DataResolver(FolderMatchesResolver::class)]
    public OptionalProp|FolderMatchesData $folderMatches;

    /**
     * Whether the system bridge shares the machine's folders, so the picker can show them.
     */
    #[Computed]
    public bool $isBridgeOn {
        get => $this->bridge->isOn();
    }

    /**
     * The folder the picker starts in, as the machine names it.
     */
    #[Computed]
    public string $homeFolder {
        get => $this->bridge->homeFolder();
    }

    /**
     * The line above the picker's folders.
     */
    #[Computed]
    public string $rootLabel {
        get => 'Folders in '.$this->bridge->homeFolder();
    }

    /**
     * Where the chosen folder is posted to become the project.
     */
    #[Computed]
    public string $connectHref {
        get => route('setup.folder.store');
    }

    /**
     * Where the command way starts: it makes the project and shows its command.
     */
    #[Computed]
    public string $commandHref {
        get => route('setup.local.store');
    }

    /**
     * Where Back goes: the ways to connect a project.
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
     * The step under the Projects domain's setup pages.
     */
    public function component(): string
    {
        return 'setups/Folder';
    }

    protected function title(): string
    {
        return 'Choose a folder';
    }

    protected function line(): string
    {
        return 'Select the folder your project is in.';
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

    protected function options(): array
    {
        $command = SetupOptionData::from([
            'choice' => self::COMMAND,
            'icon' => Icon::Terminal,
            'title' => 'Run one command',
            'line' => "Run one command in your project's folder.",
        ]);

        if (! $this->bridge->isOn()) {
            return [
                $command,
            ];
        }

        $picker = SetupOptionData::from([
            'choice' => self::PICKER,
            'icon' => Icon::Project,
            'title' => 'Choose a folder',
            'line' => "Pick your project's folder on this machine.",
        ]);

        return [
            $picker,
            $command,
        ];
    }
}
