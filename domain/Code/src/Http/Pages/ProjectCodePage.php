<?php

declare(strict_types=1);

namespace Domain\Code\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Code\Contracts\CodeRequest;
use Domain\Code\Data\CodePlaceData;
use Domain\Code\Http\Layouts\CodePageLayout;
use Domain\Code\Http\Requests\ProjectCodeRequest;
use Domain\Projects\Models\Project;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor of a project, with the open file in its address.
 */
#[TypeScript]
#[PageRequest(ProjectCodeRequest::class)]
#[Policy(Project::class, Authorize::Use)]
#[Route('/projects/{project}/code/{path?}', 'code.project', patterns: ['path' => '.*'])]
final class ProjectCodePage extends CodePageLayout
{
    #[Hidden, FromContainer(ProjectCodeRequest::class)]
    public ProjectCodeRequest $request;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->record()->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function codeRequest(): CodeRequest
    {
        return $this->request;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function place(): CodePlaceData
    {
        $project = ['project' => $this->request->recordId()];

        return CodePlaceData::from([
            'address' => route('code.project', $project),
            'backLabel' => __('code.place.back_to_project'),
            'backHref' => route('projects.show', $project),
            'quoteSource' => 'project='.$this->request->recordId(),
        ]);
    }
}
