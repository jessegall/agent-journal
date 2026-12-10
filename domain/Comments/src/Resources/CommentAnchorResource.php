<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use App\Deprecated\Data\Concerns\HydratesComputedModelValue;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Domain\Comments\Data\TextAnchor;
use Domain\Comments\Models\Comment;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A comment anchor as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class CommentAnchorResource extends Resource
{
    use HydratesComputedModelValue;

    #[Computed]
    public string $versionLabel {
        get => $this->anchorText->versionLabel;
    }

    #[Computed]
    public int|null $sectionNumber {
        get => $this->anchorText->sectionNumber;
    }

    #[Computed]
    public int $firstLine {
        get => $this->anchorText->firstLine;
    }

    #[Computed]
    public int $lastLine {
        get => $this->anchorText->lastLine;
    }

    #[Computed]
    public string|null $quote {
        get => $this->anchorText->quote;
    }

    #[Computed]
    public int|null $startOffset {
        get => $this->anchorText->startOffset;
    }

    #[Computed]
    public int|null $endOffset {
        get => $this->anchorText->endOffset;
    }

    #[Computed]
    public string $anchorType {
        get => $this->anchorText->type->value;
    }

    /**
     * @param  RelatedResource<CommentResource>  $comment
     */
    public function __construct(
        #[Hidden]
        public readonly TextAnchor $anchorText,
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $commentId,
        #[RelatedResourceOf(Comment::class)]
        public readonly RelatedResource $comment = new RelatedResource(),
    ) {}
}
