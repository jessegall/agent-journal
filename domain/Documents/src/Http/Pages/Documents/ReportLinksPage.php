<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Documents\Data\RecordLinksSectionData;
use Domain\Documents\Http\Layouts\Documents\ReportShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportLinksDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report at its Links tab: the records it links to.
 *
 * @deprecated
 */
#[TypeScript]
final class ReportLinksPage extends ReportShowPageLayout
{
    public const string ROUTE = 'documents.report-links';

    #[DataResolver(ReportLinksDataResolver::class)]
    public ClosureLazy|RecordLinksSectionData $links;

    public static function key(): string
    {
        return 'links';
    }

    public static function label(): string
    {
        return 'Links';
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
        return 'pages/documents/partials/RecordLinksTab';
    }
}
