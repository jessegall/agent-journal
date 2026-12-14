<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\SystemBridge\SystemBridge;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\FolderListingData;
use App\Http\Data\FolderMatchesData;
use App\Http\Layouts\Resolvers\FolderListingResolver;
use App\Http\Layouts\Resolvers\FolderMatchesResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Screens\Attributes\Route;
use Inertia\OptionalProp;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that chooses the project's folder on this machine: from the folder picker when the system bridge
 * is on, or by running one command in the folder.
 */
#[TypeScript]
#[Route('/setup/folder', 'setup.connect.folder', [RecordSetupStep::class])]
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

    #[Computed]
    public string $bridgeNote {
        get => __('projects.pages.setups.folder.bridge_note');
    }

    #[Computed]
    public string $pickerTitle {
        get => __('projects.pages.setups.folder.picker_title');
    }

    #[Computed]
    public string $searchLabel {
        get => __('projects.pages.setups.folder.search_label');
    }

    #[Computed]
    public string $loadingText {
        get => __('projects.pages.setups.folder.loading_text');
    }

    #[Computed]
    public string $emptyText {
        get => __('projects.pages.setups.folder.empty_text');
    }

    #[Computed]
    public string $noChosenText {
        get => __('projects.pages.setups.folder.no_chosen_text');
    }

    #[Computed]
    public string $selectLabel {
        get => __('projects.pages.setups.folder.select_label');
    }

    #[Computed]
    public string $cancelLabel {
        get => __('projects.pages.setups.folder.cancel_label');
    }

    #[Computed]
    public string $tryAgainLabel {
        get => __('projects.pages.setups.folder.try_again_label');
    }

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
        get => __('projects.pages.setups.folder', ['home_folder' => $this->bridge->homeFolder()]);
    }

    /**
     * Where the chosen folder is posted to become the project.
     */
    #[Computed]
    public string $connectHref {
        get => route('setup.connect.folder.store');
    }

    /**
     * Where the command way starts: it makes the project and shows its command.
     */
    #[Computed]
    public string $commandHref {
        get => route('setup.connect.local.store');
    }

    #[Override]
    public function component(): string
    {
        return 'setups/Folder';
    }

    #[Override]
    protected function title(): string
    {
        return __('projects.pages.setups.folder.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('projects.pages.setups.folder.line');
    }

    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    #[Override]
    protected function options(): array
    {
        $command = SetupOptionData::from([
            'choice' => self::COMMAND,
            'icon' => Icon::Terminal,
            'title' => __('projects.pages.setups.folder.options.title.run_one_command'),
            'line' => __('projects.pages.setups.folder.options.line.run_one_command'),
        ]);

        if (! $this->bridge->isOn()) {
            return [
                $command,
            ];
        }

        $picker = SetupOptionData::from([
            'choice' => self::PICKER,
            'icon' => Icon::Project,
            'title' => __('projects.pages.setups.folder.options.title.choose_a_folder'),
            'line' => __('projects.pages.setups.folder.options.line.pick_your_projects'),
        ]);

        return [
            $picker,
            $command,
        ];
    }
}
