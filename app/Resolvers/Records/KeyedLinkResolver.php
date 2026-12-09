<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Resolvers\Dtos\Support\RecordKeySelection;
use App\Records\Models\Link;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The links between a record and the record of a type and id.
 *
 * @extends AbstractResolver<Collection<int, Link>>
 */
final class KeyedLinkResolver extends AbstractResolver
{
    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(LinkResolver::TOUCHING, 'record', LinkResolver::TOUCHING_KEY, 'type', 'id')]
        private readonly LinkResolver $links,

    ) {}

    /**
     * The resolver of the links between the record and the other one.
     */
    public static function between(Model $record, RecordIdentity $other): self
    {
        $selection = new RecordKeySelection($record, $other->type, $other->id);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Link>
     */
    protected function resolveValue(): Collection
    {
        return $this->links->resolve();
    }
}
