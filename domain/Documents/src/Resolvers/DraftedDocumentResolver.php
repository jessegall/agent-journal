<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Records\Dtos\Support\RecordNumberSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Models\Document;
use PhpOption\Option;

/**
 * The shared, published document of this number with its draft; none when no such document has the number.
 *
 * @extends AbstractResolver<Option<Document>>
 */
final class DraftedDocumentResolver extends AbstractResolver
{
    /**
     * @param  DocumentResolver<Option<Document>>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(DocumentResolver::SHARED_PUBLISHED), Scoped(DocumentResolver::WITH_DRAFT), Scoped(DocumentResolver::WITH_NUMBER)]
        private readonly DocumentResolver $document,

    ) {}

    /**
     * The resolver of the published document of this number, with its draft.
     */
    public static function withNumber(int $number): self
    {
        $selection = new RecordNumberSelection($number);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Document>
     */
    protected function resolveValue(): Option
    {
        return $this->document->resolve();
    }
}
