<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Records\Models\Link;
use App\Deprecated\Resolvers\Records\LinkResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** @extends AbstractResolver<Collection<int, Link>> 
 * @deprecated
 */
final class RecordPairLinkResolver extends AbstractResolver
{
    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly LinkResolver $links,

        // ----------[ Dependencies ]----------

        private readonly Collection $records,

    ) {}

    /** @param array<string, Model>|list<Model> $records */
    public static function forModels(array $records): self
    {
        $context = ResolverContext::of(['records' => new Collection($records)]);

        return ResolverFactory::build(self::class, $context, ['records' => new Collection($records)]);
    }

    /** @return Collection<int, Link> */
    protected function resolveValue(): Collection
    {
        return $this->links->betweenRecords($this->records->all())->resolve();
    }
}
