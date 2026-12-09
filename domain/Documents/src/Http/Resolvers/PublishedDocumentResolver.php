<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Records\Dtos\Support\RecordNumberSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use PhpOption\Option;

/**
 * The published document of this number shared with the caller, with its draft; none when there is none.
 *
 * @extends AbstractResolver<Option<Document>>
 */
final class PublishedDocumentResolver extends AbstractResolver
{
    /**
     * @param  DocumentResolver<Option<Document>>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('draft'), Scoped(DocumentResolver::SHARED_PUBLISHED, DocumentResolver::WITH_NUMBER)]
        private readonly DocumentResolver $document,

    ) {}

    /**
     * The resolver of the published document of this number.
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
