<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Engine\SystemBridge\Contracts\SystemBridge;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Projects\Data\FolderListingData;
use Domain\Projects\Data\FolderMatchesData;
use Domain\Projects\Data\FolderPickerData;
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
 * The add project dialog's step that chooses the project's folder on this machine, as the setup's folder step does:
 * from the folder picker when the system bridge is on, or by running one command in the folder.
 */
#[TypeScript]
#[StepComponent('components/setups/FolderStep')]
final class FolderProjectDialog extends AddProjectStepDialog
{
    #[Hidden, FromContainer(SystemBridge::class)]
    public SystemBridge $bridge;

    /**
     * The folders in one folder of the machine, read only when the picker opens a folder.
     */
    #[DataResolver(FolderListingResolver::class)]
    public OptionalProp|FolderListingData $folderListing;

    /**
     * The folders whose names hold the words typed in the picker of a form, read only when it searches.
     */
    #[DataResolver(FolderMatchesResolver::class)]
    public OptionalProp|FolderMatchesData $folderMatches;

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
    public NextStepData $connectedStep {
        get => NextStepData::opening(DialogReferenceData::to(ProjectAddedDialog::class));
    }

    /**
     * Where the command way shows the command to run in the folder.
     */
    #[Computed]
    public NextStepData $commandStep {
        get => NextStepData::opening(DialogReferenceData::to(LocalProjectDialog::class));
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
