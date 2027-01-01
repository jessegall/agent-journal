<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Artifacts\Events\ArtifactVisitorCommentEvent;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Data\VisitorCommentData;
use Domain\Artifacts\Http\Layouts\ArtifactPageLayout;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Requests\ArtifactCommentsRequest;
use Domain\Artifacts\Http\Resolvers\VisitorCommentReader;
use Domain\Artifacts\Models\Artifact;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Http\Layouts\Concerns\HasEveryComment;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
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

    #[Hidden, FromContainer(VisitorCommentReader::class)]
    public VisitorCommentReader $visitors;

    /**
     * What visitors of the public link wrote.
     *
     * @var LiveProp|ClosureLazy|list<VisitorCommentData>
     */
    #[Computed]
    #[DataCollectionOf(VisitorCommentData::class)]
    public LiveProp|ClosureLazy|array $visitorComments {
        get => $this->followed(
            fn (): array => $this->visitors->commentsOn($this->request->recordId()),
            [ArtifactVisitorCommentEvent::class],
        );
    }

    /**
     * The press that deletes every comment of visitors; empty for who may not.
     *
     * @var ClosureLazy|list<PageActionData>
     */
    #[Computed]
    public ClosureLazy|array $removeAllVisitorComments {
        get => Lazy::closure(fn (): array => $this->visitors->removingAllOf($this->request->recordId()));
    }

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
        return $this->reader->lineOf($this->request);
    }
}
