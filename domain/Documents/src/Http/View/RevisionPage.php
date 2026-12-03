<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use App\Http\Pages\Attributes\Resolver;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Resolvers\RevisionBodyResolver;
use Domain\Documents\Resolvers\RevisionResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One saved revision of a document on its own page: the revision and its text as safe HTML.
 */
#[TypeScript]
final class RevisionPage extends Data
{
    public function __construct(
        #[Resolver(RevisionResolver::class)]
        public readonly RevisionView $revision,
        #[Resolver(RevisionBodyResolver::class)]
        public readonly string $bodyHtml,
    ) {}
}
