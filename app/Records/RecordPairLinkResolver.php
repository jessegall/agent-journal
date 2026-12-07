<?php

declare(strict_types=1);

namespace App\Records;

use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\SourcedPredicateScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** @extends AbstractResolver<Collection<int, Link>> */
// ----------[ Scopes ]----------

#[Scoped(Link::class, [new SourcedPredicateScope('betweenRecords', new Bind('all', 'records'), 'array')])]
final class RecordPairLinkResolver extends AbstractResolver
{
    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private readonly LinkResolver $links,

    ) {}

    /** @param array<string, Model>|list<Model> $records */
    public static function forModels(array $records): self
    {
        $context = ResolverContext::of(['records' => new Collection($records)]);

        return ResolverFactory::build(self::class, $context);
    }

    /** @return Collection<int, Link> */
    protected function resolveValue(): Collection
    {
        return $this->links->resolve();
    }
}
