<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\Link;
use App\Resolvers\Dtos\Support\RecordSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The links with this record on either side, as many as its linked cards show.
 *
 * @extends AbstractResolver<Collection<int, Link>>
 *
 * @deprecated
 */
final class RecordLinkResolver extends AbstractResolver
{
    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly LinkResolver $links,

        // ----------[ Dependencies ]----------

        private readonly RecordSelection $page,

    ) {}

    /**
     * The resolver of the links this record's cards show.
     */
    public static function of(Model $record): self
    {
        $selection = new RecordSelection($record);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Link>
     */
    protected function resolveValue(): Collection
    {
        return $this->links->shownFor($this->page->record)->resolve();
    }
}
