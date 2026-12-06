<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Pages\Attributes\Resolver;
use Domain\Comments\Data\CommentList;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Data\DocumentTextTabData;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentCommentsResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentTextTabResolver;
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

    #[Resolver(DocumentTextTabResolver::class)]
    public ClosureLazy|DocumentTextTabData $text;

    /** @var ScrollProp<CommentList>|CommentList */
    #[Resolver(DocumentCommentsResolver::class)]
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
