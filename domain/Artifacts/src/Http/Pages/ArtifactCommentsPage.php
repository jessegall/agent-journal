<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Layouts\ArtifactPageLayout;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Requests\ArtifactCommentsRequest;
use Domain\Artifacts\Models\Artifact;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Http\Layouts\Concerns\HasEveryComment;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The comments on an artifact as a whole.
 */
#[TypeScript]
#[Policy(Artifact::class, Authorize::Read)]
#[PageRequest(ArtifactCommentsRequest::class)]
#[RequiresOptionalDomain(CommentsDomain::class)]
#[Route('/artifacts/{artifact}/comments', 'artifacts.comments', middleware: [KeepScreenPageApart::class])]
final class ArtifactCommentsPage extends ArtifactPageLayout
{
    use HasEveryComment;

    #[Override]
    public function component(): string
    {
        return 'artifacts/Comments';
    }

    #[Override]
    protected function commentedRecord(): RecordReference
    {
        return RecordReference::to(Artifact::class, $this->request->recordId());
    }

    #[Override]
    protected function readLine(): ArtifactLineData
    {
        return $this->reader->lineOf($this->request->record(), $this->request->versionNumber());
    }
}
