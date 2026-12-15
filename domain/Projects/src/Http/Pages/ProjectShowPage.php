<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\DeletionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\ProjectChangesData;
use Domain\Projects\Data\ProjectTransfersData;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Http\CheckoutChangesDialog;
use Domain\Projects\Http\GetFilesDialog;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Domain\Projects\Http\ProjectDeleteDialog;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Http\Resolvers\ProjectChangesResolver;
use Domain\Projects\Http\Resolvers\ProjectDeletionsResolver;
use Domain\Projects\Http\Resolvers\ProjectTransfersResolver;
use Domain\Projects\Http\SendFilesDialog;
use Domain\Projects\Http\StorageDeleteDialog;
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
     * The changed files of each agent that works in the project, read only when Review opens.
     */
    #[DataResolver(ProjectChangesResolver::class)]
    public OptionalProp|ProjectChangesData $changes;

    /**
     * What would be lost with the project and with each of its copies, read only when a Delete opens.
     */
    #[DataResolver(ProjectDeletionsResolver::class)]
    public OptionalProp|DeletionsData $deletions;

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
            $dialogs[] = SendFilesDialog::of(TransferDirection::Send->value);
            $dialogs[] = GetFilesDialog::of(TransferDirection::Get->value);
        }

        $dialogs[] = ProjectDeleteDialog::of($project->id);

        return [
            ...$dialogs,
            ...parent::dialogs(),
        ];
    }
}
