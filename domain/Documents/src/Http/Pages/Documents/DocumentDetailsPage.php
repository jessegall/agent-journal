<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentDetailsDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document at its Details tab: what needs attention and how it was settled.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentDetailsPage extends DocumentShowPageLayout
{
    public const string ROUTE = 'documents.document-details';

    #[DataResolver(DocumentDetailsDataResolver::class)]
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
        return 30;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/documents/partials/DocumentDetailsTab';
    }
}
