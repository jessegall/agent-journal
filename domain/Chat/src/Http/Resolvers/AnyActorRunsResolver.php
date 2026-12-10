<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Processes\Models\ProcessRun;
use App\Records\Dtos\Support\RecordIdSelection;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\IdList;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The runs of these ids whichever actor started them, with all their segments.
 *
 * @extends AbstractResolver<Collection<int, ProcessRun>>
 */
final class AnyActorRunsResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('segments')]
        private readonly ProcessRunResolver $runs,

        // ----------[ Dependencies ]----------

        private readonly RecordIdSelection $page,

    ) {}

    /**
     * The resolver of the runs of these ids.
     *
     * @param  string|list<string>  ...$ids
     */
    public static function among(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);
        $selection = new RecordIdSelection($flatIds);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, ProcessRun>
     */
    protected function resolveValue(): Collection
    {
        return $this->runs->anyActorAmong($this->page->ids)->resolve();
    }
}
