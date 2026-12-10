<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Comments\Data\CommentList;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Data\DocumentBodyData;
use Domain\Documents\Http\Pages\Documents\Data\DocumentCommentContextData;
use Domain\Documents\Http\Pages\Documents\Resolvers\AnchoredCommentsDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentBodyDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentCommentContextDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentCommentsDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentPublicShareDataResolver;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document at its Text tab, the document's own address: its lines with their comments.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentTextPage extends DocumentShowPageLayout
{
    public const string ROUTE = 'documents.document';

    #[DataResolver(DocumentBodyDataResolver::class)]
    public ClosureLazy|DocumentBodyData $documentText;

    #[DataResolver(DocumentCommentContextDataResolver::class)]
    public ClosureLazy|DocumentCommentContextData $commentContext;

    #[DataResolver(DocumentPublicShareDataResolver::class)]
    public ClosureLazy|bool $publicShare;

    /**
     * @var ScrollProp<CommentList>|CommentList
     */
    #[DataResolver(DocumentCommentsDataResolver::class)]
    public ScrollProp|CommentList $comments;

    /**
     * The anchored comment named by the anchor and revision of the visit, read only when they are asked for.
     */
    #[DataResolver(AnchoredCommentsDataResolver::class)]
    public OptionalProp|CommentList $anchoredComments;

    public static function key(): string
    {
        return 'text';
    }

    public static function label(): string
    {
        return 'Text';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 0;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/documents/partials/DocumentTextTab';
    }
}
