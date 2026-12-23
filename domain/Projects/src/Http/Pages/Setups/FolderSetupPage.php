<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Engine\SystemBridge\Contracts\SystemBridge;
use App\Http\Attributes\DataResolver;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\FolderListingData;
use Domain\Projects\Data\FolderMatchesData;
use Domain\Projects\Data\FolderPickerData;
use Domain\Projects\Http\Requests\SetupConnectFolderRequest;
use Domain\Projects\Http\Resolvers\FolderListingResolver;
use Domain\Projects\Http\Resolvers\FolderMatchesResolver;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that chooses the project's folder on this machine: from the folder picker when the system bridge
 * is on, or by running one command in the folder.
 */
#[TypeScript]
#[Route('/setup/folder', 'setup.connect.folder', [RecordSetupStep::class])]
#[PageRequest(SetupConnectFolderRequest::class)]
final class FolderSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SystemBridge::class)]
    public SystemBridge $bridge;

    /**
     * The folder picker: whether the bridge shows the machine's folders, where it starts and its texts.
     */
    #[Computed]
    public ClosureLazy|FolderPickerData $folder {
        get => Lazy::closure(fn (): FolderPickerData => FolderPickerData::of($this->bridge));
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
     * Where the chosen folder is posted to become the project.
     */
    #[Computed]
    public ClosureLazy|string $connectHref {
        get => Lazy::closure(fn (): string => route('setup.connect.folder.store'));
    }

    /**
     * Where the command way starts: it makes the project and shows its command.
     */
    #[Computed]
    public ClosureLazy|string $commandHref {
        get => Lazy::closure(fn (): string => route('setup.connect.local.store'));
    }

    /**
     * Where the step goes once the chosen folder is the project.
     */
    #[Computed]
    public ClosureLazy|NextStepData $connectedStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at(route('setup.connected', absolute: false)));
    }

    /**
     * Where the command way shows the command to run in the folder.
     */
    #[Computed]
    public ClosureLazy|NextStepData $commandStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at(route('setup.connect.local', absolute: false)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Folder';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return FolderPickerData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return FolderPickerData::line();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function options(): array
    {
        return FolderPickerData::of($this->bridge)->wayOptions();
    }
}
