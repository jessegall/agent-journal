<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\Link;
use App\Resolvers\Dtos\Support\RecordPairSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The links between two records.
 *
 * @extends AbstractResolver<Collection<int, Link>>
 *
 * @deprecated
 */
final class LinkBetweenResolver extends AbstractResolver
{
    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly LinkResolver $links,

        // ----------[ Dependencies ]----------

        private readonly RecordPairSelection $page,

    ) {}

    /**
     * The resolver of the links between these two records.
     */
    public static function of(Model $first, Model $second): self
    {
        $selection = new RecordPairSelection($first, $second);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Link>
     */
    protected function resolveValue(): Collection
    {
        return $this->links->between($this->page->first, $this->page->second)->resolve();
    }
}
