<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use Domain\Projects\Data\ProjectChangesData;
use Domain\Projects\Http\CheckoutChangesDialog;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Http\Resolvers\ProjectChangesResolver;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class ProjectShowPage extends ProjectsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(ProjectRequest::class)]
    public ProjectRequest $request;

    #[RecordReader(ProjectRequest::class)]
    public ClosureLazy|RecordReaderData $reader;

    /**
     * The changed files of each agent that works in the project, read only when Review opens.
     */
    #[DataResolver(ProjectChangesResolver::class)]
    public OptionalProp|ProjectChangesData $changes;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialogs(): array
    {
        $project = $this->request->record();
        $dialogs = [];

        foreach ($project->allWorkingCheckouts() as $checkout) {
            $dialogs[] = CheckoutChangesDialog::of($checkout);
        }

        return $dialogs;
    }
}
