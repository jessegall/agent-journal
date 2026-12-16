<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\DeletionData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\CheckoutChangesData;
use Domain\Projects\Data\ProjectDockerData;
use Domain\Projects\Data\ProjectTransfersData;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Http\CheckoutChangesDialog;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Domain\Projects\Http\ProjectDeleteDialog;
use Domain\Projects\Http\ProjectDockerDialog;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Http\Resolvers\ProjectChangesResolver;
use Domain\Projects\Http\Resolvers\ProjectDeletionResolver;
use Domain\Projects\Http\Resolvers\ProjectDockerResolver;
use Domain\Projects\Http\Resolvers\ProjectTransfersResolver;
use Domain\Projects\Http\StorageDeleteDialog;
use Domain\Projects\Http\TransferDialog;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/projects/{project}', 'projects.show')]
final class ProjectShowPage extends ProjectsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(ProjectRequest::class)]
    public ProjectRequest $request;

    #[RecordReader(ProjectRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The changed files of the one agent whose Review opened, read only then.
     */
    #[DataResolver(ProjectChangesResolver::class)]
    public OptionalProp|CheckoutChangesData $changes;

    /**
     * What would be lost with the project or with the one copy whose Delete opened, read only then.
     */
    #[DataResolver(ProjectDeletionResolver::class)]
    public OptionalProp|DeletionData $deletion;

    /**
     * The project's own Docker, read only when its dialog opens.
     */
    #[DataResolver(ProjectDockerResolver::class)]
    public OptionalProp|ProjectDockerData $projectDocker;

    /**
     * The newest transfer of each direction of a linked project, read only when its dialog opens.
     */
    #[DataResolver(ProjectTransfersResolver::class)]
    public OptionalProp|ProjectTransfersData $transfers;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialogs(): array
    {
        $project = $this->request->record();
        $dialogs = [];

        foreach ($project->allWorkingCheckouts() as $checkout) {
            $dialogs[] = CheckoutChangesDialog::of($checkout->id);
        }

        foreach ($project->allStorages()->filter->isDeletable() as $storage) {
            $dialogs[] = StorageDeleteDialog::of($storage->id);
        }

        if ($project->isLinked()) {
            $dialogs[] = TransferDialog::of(TransferDirection::Send->value);
            $dialogs[] = TransferDialog::of(TransferDirection::Get->value);
        }

        $dialogs[] = ProjectDockerDialog::of($project->id);
        $dialogs[] = ProjectDeleteDialog::of($project->id);

        return [
            ...$dialogs,
            ...parent::dialogs(),
        ];
    }
}
