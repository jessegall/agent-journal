<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Documents\Data\RevisionCard;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentHistoryDataResolver;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document at its History tab: its closed revisions.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentHistoryPage extends DocumentShowPageLayout
{
    public const string ROUTE = 'documents.document-history';

    /**
     * @var ClosureLazy|list<RevisionCard>
     */
    #[DataResolver(DocumentHistoryDataResolver::class), DataCollectionOf(RevisionCard::class)]
    public ClosureLazy|array $history;

    public static function key(): string
    {
        return 'history';
    }

    public static function label(): string
    {
        return 'History';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 10;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/documents/partials/DocumentHistoryTab';
    }
}
