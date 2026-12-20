<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Attributes\Dialog;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Http\Dialogs\DeleteStorageDialog;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Domain\Projects\Http\Requests\ProjectRequest;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/projects/{project}', 'projects.show')]
#[Dialog(CheckoutChangesDialog::class, DeleteStorageDialog::class)]
final class ProjectShowPage extends ProjectsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(ProjectRequest::class)]
    public ProjectRequest $request;

    #[RecordReader(ProjectRequest::class)]
    public LiveProp|RecordReaderData $reader;
}
