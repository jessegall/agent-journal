<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Dtos\Support\DocumentReferenceSelection;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\Scopes\DocumentReferenceScope;

/**
 * The document a reference names, by number or id, with its current revision and locked for a change; a reference
 * no document has is refused as a missing document.
 *
 * @extends AbstractResolver<Document>
 */
final class LockedDocumentResolver extends AbstractResolver
{
    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision'), Scoped(new DocumentReferenceScope('reference'))]
        private readonly DocumentResolver $document,

    ) {}

    /**
     * The resolver of the document this reference names, locked.
     */
    public static function of(string $reference): self
    {
        $selection = new DocumentReferenceSelection($reference);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): Document
    {
        return $this->document->resolve();
    }
}
