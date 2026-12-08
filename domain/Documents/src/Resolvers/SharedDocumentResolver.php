<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Models\Document;
use Illuminate\Support\Collection;

/**
 * The shared and published documents among these ids, with their current revisions.
 *
 * @extends AbstractResolver<Collection<int, Document>>
 */
final class SharedDocumentResolver extends AbstractResolver
{
    /**
     * @param  DocumentResolver<Collection<int, Document>>  $documents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(DocumentResolver::SHARED_PUBLISHED, DocumentResolver::WITH_CURRENT_REVISION)]
        private readonly DocumentResolver $documents,

    ) {}

    /**
     * The resolver of the shared documents among these ids.
     *
     * @param  list<string>  $ids
     */
    public static function among(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Document>
     */
    protected function resolveValue(): Collection
    {
        return $this->documents->resolve();
    }
}
