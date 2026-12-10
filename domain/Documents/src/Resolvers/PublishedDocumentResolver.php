<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\RecordReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Dtos\Support\DocumentReferenceSelection;
use Domain\Documents\Models\Document;

/**
 * The shared, published document a reference names, by number or id, with its current revision; a reference no such document has is refused as a missing document.
 *
 * @extends AbstractResolver<Document>
 *
 * @deprecated
 */
final class PublishedDocumentResolver extends AbstractResolver
{
    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Load('currentRevision')]
        private readonly DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private readonly DocumentReferenceSelection $page,

    ) {}

    /**
     * The resolver of the published document this reference names.
     */
    public static function of(int|string $reference): self
    {
        $text = (string) $reference;
        $selection = new DocumentReferenceSelection($text);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): Document
    {
        return $this->document->sharedPublished()->withReference(RecordReference::idOrNumber($this->page->reference))->resolve();
    }
}
