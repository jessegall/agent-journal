<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Comments\Data\CommentList;
use Domain\Documents\Http\Layouts\Documents\ReportShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Data\ReportTextTabData;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportCommentsDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportTextTabDataResolver;
use Inertia\ScrollProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report at its Text tab, the report's own address: its text and comments.
 */
#[TypeScript]
final class ReportTextPage extends ReportShowPageLayout
{
    public const string ROUTE = 'documents.report';

    #[DataResolver(ReportTextTabDataResolver::class)]
    public ClosureLazy|ReportTextTabData $text;

    /**
     * @var ScrollProp<CommentList>|CommentList
     */
    #[DataResolver(ReportCommentsDataResolver::class)]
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
        return 'pages/documents/partials/ReportTextTab';
    }
}
