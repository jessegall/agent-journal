<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Domain\Projects\Http\Requests\ProjectRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class ProjectShowPage extends ProjectsPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(ProjectRequest::class)]
    public ProjectRequest $request;

    #[RecordReader(ProjectRequest::class)]
    public RecordReaderData $reader;
}
