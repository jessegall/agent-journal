<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Attributes\DataResolver;
use Domain\Documents\Data\RecordLinksSectionData;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentLinksDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document at its Links tab: the records it links to.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentLinksPage extends DocumentShowPageLayout
{
    public const string ROUTE = 'documents.document-links';

    #[DataResolver(DocumentLinksDataResolver::class)]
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
        return 20;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/documents/partials/RecordLinksTab';
    }
}
