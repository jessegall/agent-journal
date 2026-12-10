<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Records;

use App\Deprecated\Records\Models\Link;
use App\Deprecated\Resolvers\Dtos\Support\RecordTypeSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use App\Deprecated\Resolvers\Records\LinkResolver;

/**
 * The links from a record to records of a type.
 *
 * @extends AbstractResolver<Collection<int, Link>>
 *
 * @deprecated
 */
final class TypedLinkResolver extends AbstractResolver
{
    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly LinkResolver $links,

        // ----------[ Dependencies ]----------

        private readonly RecordTypeSelection $page,

    ) {}

    /**
     * The resolver of the links from the record to records of this type.
     */
    public static function from(Model $record, string $type): self
    {
        $selection = new RecordTypeSelection($record, $type);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Link>
     */
    protected function resolveValue(): Collection
    {
        return $this->links->fromRecordToType($this->page->record, $this->page->type)->resolve();
    }
}
