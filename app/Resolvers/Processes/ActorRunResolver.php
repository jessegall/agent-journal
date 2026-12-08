<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Actors\ActorReference;
use App\Actors\Dtos\Support\ActorRecordSelection;
use App\Processes\Models\ProcessRun;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The actor's runs among these ids, by id.
 *
 * @extends AbstractResolver<Collection<string, ProcessRun>>
 */
final class ActorRunResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(ProcessRunResolver::OWNED_BY, 'actor')]
        private readonly ProcessRunResolver $runs,

    ) {}

    /**
     * The resolver of the actor's runs among these ids.
     *
     * @param  list<string>  $ids
     */
    public static function among(ActorReference $actor, array $ids): self
    {
        $selection = new ActorRecordSelection($actor, $ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<string, ProcessRun>
     */
    protected function resolveValue(): Collection
    {
        return $this->runs->resolve()->keyBy('id');
    }
}
