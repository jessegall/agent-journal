<?php

declare(strict_types=1);

namespace App\Records;

use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\SourcedPredicateScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(Link::class, [
    new SourcedPredicateScope('betweenRecords', Bind::inEntry('records', 'all'), 'array'),
])]
final readonly class RecordLinkReader
{
    /**
     * @param LinkResolver<Collection<int, Link>> $between
     * @param LinkResolver<Collection<int, Link>> $touching
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private LinkResolver $between,

        #[Resolve(Resolve::COLLECTION), Scoped([
            new SourcedPredicateScope('touchingRecords', Bind::inEntry('records', 'all'), 'array'),
        ])]
        private LinkResolver $touching,

    ) {}

    /** @param array<string, Model>|list<Model> $records */
    public static function forModels(array $records): self
    {
        $context = ResolverContext::of(['records' => new Collection($records)]);

        return ResolverFactory::build(self::class, $context);
    }

    /** @return Collection<int, Link> */
    public function between(): Collection
    {
        return $this->between->resolve();
    }

    /** @return Collection<int, Link> */
    public function touching(): Collection
    {
        return $this->touching->resolve();
    }
}
