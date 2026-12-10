<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Data\RecordCommentsSectionData;
use Domain\Documents\Http\Layouts\Documents\ReportShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportBodyDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportCommentContextDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportCommentsDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportPublicShareDataResolver;
use Inertia\ScrollProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report at its Text tab, the report's own address: its text and comments.
 *
 * @deprecated
 */
#[TypeScript]
final class ReportTextPage extends ReportShowPageLayout
{
    public const string ROUTE = 'documents.report';

    /**
     * The report's text as safe HTML.
     */
    #[DataResolver(ReportBodyDataResolver::class)]
    public ClosureLazy|string $text;

    #[DataResolver(ReportCommentContextDataResolver::class)]
    public ClosureLazy|RecordCommentsSectionData $commentContext;

    #[DataResolver(ReportPublicShareDataResolver::class)]
    public ClosureLazy|bool $publicShare;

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
