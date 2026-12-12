<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Domain\Projects\Http\Requests\ProjectRequest;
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

    private const string LINK_DIALOG = 'projects.link';

    private const string LINK_LABEL = 'Link a folder';

    #[Hidden, FromContainer(ProjectRequest::class)]
    public ProjectRequest $request;

    #[RecordReader(ProjectRequest::class)]
    public ClosureLazy|RecordReaderData $reader;

    /**
     * Linking a folder of the user's machine to the project, then the project's own actions.
     *
     * @return list<PageActionData>
     */
    protected function recordActions(): array
    {
        $link = PageActionData::dialog(self::LINK_LABEL, self::LINK_DIALOG);
        $project = $this->request->record();
        $actions = $project->recordActions()->actions;

        return [
            $link,
            ...$actions,
        ];
    }

    /**
     * The dialog that makes the project's link line, which the user runs in their folder.
     *
     * @return list<CreationFormData>
     */
    protected function recordForms(): array
    {
        $url = route('projects.link', $this->request->recordId());
        $form = CreationFormData::of(self::LINK_DIALOG, self::LINK_LABEL, [], 'Make the link line', $url);

        return [
            $form,
        ];
    }
}
