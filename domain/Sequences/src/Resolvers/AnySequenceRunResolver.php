<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Sequences\Models\SequenceRun;
use Illuminate\Support\Collection;

/**
 * The sequence runs among these ids, whoever follows them.
 *
 * @extends AbstractResolver<Collection<int, SequenceRun>>
 */
final class AnySequenceRunResolver extends AbstractResolver
{
    /**
     * @param  SequenceRunResolver<Collection<int, SequenceRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(SequenceRunResolver::ACROSS_ACTORS)]
        private readonly SequenceRunResolver $runs,

    ) {}

    /**
     * The resolver of the runs among these ids.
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
     * @return Collection<int, SequenceRun>
     */
    protected function resolveValue(): Collection
    {
        return $this->runs->resolve();
    }
}
