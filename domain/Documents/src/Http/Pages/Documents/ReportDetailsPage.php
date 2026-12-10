<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Http\Layouts\Documents\ReportShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportDetailsDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report at its Details tab: what needs attention and how it was settled.
 *
 * @deprecated
 */
#[TypeScript]
final class ReportDetailsPage extends ReportShowPageLayout
{
    public const string ROUTE = 'documents.report-details';

    #[DataResolver(ReportDetailsDataResolver::class)]
    public ClosureLazy|RecordInspection $details;

    public static function key(): string
    {
        return 'details';
    }

    public static function label(): string
    {
        return 'Details';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 20;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/documents/partials/ReportDetailsTab';
    }
}
