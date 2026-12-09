<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Comments\Data\CommentList;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Data\DocumentTextTabData;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentCommentsDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentTextTabDataResolver;
use Inertia\ScrollProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document at its Text tab, the document's own address: its lines with their comments.
 */
#[TypeScript]
final class DocumentTextPage extends DocumentShowPageLayout
{
    public const string ROUTE = 'documents.document';

    #[DataResolver(DocumentTextTabDataResolver::class)]
    public ClosureLazy|DocumentTextTabData $text;

    /**
     * @var ScrollProp<CommentList>|CommentList
     */
    #[DataResolver(DocumentCommentsDataResolver::class)]
    public ScrollProp|CommentList $comments;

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
