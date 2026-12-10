<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Processes;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Dtos\Support\ActorRequestSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;

/**
 * The actor's run admitted under a request key; none before the key was admitted.
 *
 * @extends AbstractResolver<Option<ProcessRun>>
 *
 * @deprecated
 */
final class AdmittedRunResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private readonly ActorRequestSelection $page,

    ) {}

    /**
     * The resolver of the actor's run under this request key.
     */
    public static function of(ActorReference $actor, string $requestKey): self
    {
        $selection = new ActorRequestSelection($actor, $requestKey);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<ProcessRun>
     */
    protected function resolveValue(): Option
    {
        return $this->run->ownedBy($this->page->actor)->ofAdmission($this->page->requestId)->resolve();
    }
}
