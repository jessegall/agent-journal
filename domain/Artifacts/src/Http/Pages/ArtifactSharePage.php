<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Events\ArtifactReviewEvent;
use Domain\Artifacts\Http\Data\ArtifactReviewData;
use Domain\Artifacts\Http\Data\ReleaseWordsData;
use Domain\Artifacts\Http\Layouts\ArtifactPageLayout;
use Domain\Artifacts\Http\Middleware\AnswerOwnPageOnly;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Requests\ArtifactShareRequest;
use Domain\Artifacts\Http\Resolvers\ReviewReader;
use Domain\Artifacts\Models\Artifact;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The review of one version of an artifact before it is shared by link.
 */
#[TypeScript]
#[Policy(Artifact::class, Authorize::Use)]
#[PageRequest(ArtifactShareRequest::class)]
#[Route('/artifacts/{artifact}/versions/{version}/share', 'artifacts.share', middleware: [
    AnswerOwnPageOnly::class,
    KeepScreenPageApart::class,
], isSensitive: true)]
final class ArtifactSharePage extends ArtifactPageLayout
{
    #[Hidden, FromContainer(ReviewReader::class)]
    public ReviewReader $reviews;

    /**
     * Where sharing stands.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|ArtifactReviewData $review {
        get => $this->followed(
            fn (): ArtifactReviewData => $this->reviews->reviewOf(
                $this->request->record(),
                $this->request->versionNumber(),
            ),
            [ArtifactReviewEvent::class],
        );
    }

    /**
     * Every word the files of the copy send out, read when the person asks what goes out.
     *
     * @var OptionalProp|list<ReleaseWordsData>
     */
    #[Computed, DiffersPerPage]
    #[DataCollectionOf(ReleaseWordsData::class)]
    public OptionalProp|array $words {
        get => new OptionalProp(fn (): array => $this->reviews->wordsOf($this->request->record()));
    }

    #[Override]
    public function component(): string
    {
        return 'artifacts/Share';
    }

    #[Override]
    protected function readLine(): ArtifactLineData
    {
        return $this->reader->lineOf($this->request);
    }
}
