<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Dtos\Support\StopSelection;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The check of a stop, whichever session's; none before the stop opened one.
 *
 * @extends AbstractResolver<Option<StopCheck>>
 */
final class AnySessionStopCheckResolver extends AbstractResolver
{
    /**
     * @param  StopCheckResolver<Option<StopCheck>>  $check
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(StopCheckResolver::OF_STOP_IN_ANY_SESSION)]
        private readonly StopCheckResolver $check,

    ) {}

    /**
     * The resolver of the stop's check.
     */
    public static function of(StopIdentity $stop): self
    {
        $selection = new StopSelection($stop);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<StopCheck>
     */
    protected function resolveValue(): Option
    {
        return $this->check->resolve();
    }
}
