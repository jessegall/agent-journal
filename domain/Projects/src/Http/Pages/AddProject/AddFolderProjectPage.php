<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\AddProject;

use App\Engine\SystemBridge\Contracts\SystemBridge;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\FolderListingData;
use Domain\Projects\Data\FolderPickerData;
use Domain\Projects\Http\Layouts\AddProjectStepPageLayout;
use Domain\Projects\Http\Requests\ConnectFolderRequest;
use Domain\Projects\Http\Resolvers\FolderListingResolver;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that chooses the project's folder on this machine, as the setup's folder step does:
 * from the folder picker when the system bridge is on, or by running one command in the folder.
 */
#[TypeScript]
#[Route('/projects/add/folder', 'projects.add.folder')]
final class AddFolderProjectPage extends AddProjectStepPageLayout
{
    #[Hidden, FromContainer(SystemBridge::class)]
    public SystemBridge $bridge;

    /**
     * The folders in one folder of the machine, read only when the picker opens a folder.
     */
    #[DataResolver(FolderListingResolver::class)]
    public OptionalProp|FolderListingData $folderListing;

    /**
     * The folder picker: whether the bridge shows the machine's folders, where it starts and its texts.
     */
    #[Computed]
    public ClosureLazy|FolderPickerData $folder {
        get => Lazy::closure(fn (): FolderPickerData => FolderPickerData::of($this->bridge));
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

    /**
     * Where the step goes once the chosen folder is the project.
     */
    #[Computed]
    public string $connectedHref {
        get => route('projects.add.connected', ['project' => ConnectFolderRequest::MADE_RECORD], absolute: false);
    }

    /**
     * Where the command way shows the command to run in the folder.
     */
    #[Computed]
    public string $commandStepHref {
        get => route('projects.add.local', absolute: false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/setups/FolderStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return FolderPickerData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return FolderPickerData::line();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepOptions(): array
    {
        return FolderPickerData::of($this->bridge)->wayOptions();
    }
}
