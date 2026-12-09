<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Actors\ActorReference;
use App\Resolvers\Dtos\Support\ActorRequestSelection;
use App\Processes\Models\ProcessRun;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The actor's run admitted under a request key; none before the key was admitted.
 *
 * @extends AbstractResolver<Option<ProcessRun>>
 */
final class AdmittedRunResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ProcessRunResolver::OWNED_BY), Scoped(ProcessRunResolver::OF_ADMISSION, 'requestId')]
        private readonly ProcessRunResolver $run,

    ) {}

    /**
     * The resolver of the actor's run under this request key.
     */
    public static function of(ActorReference $actor, string $requestKey): self
    {
        $selection = new ActorRequestSelection($actor, $requestKey);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ProcessRun>
     */
    protected function resolveValue(): Option
    {
        return $this->run->resolve();
    }
}
