<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers;

use App\Drivers\Dtos\Support\HookIdSelection;
use App\Drivers\Models\HookCall;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The hook call the driver gave this hook id; none before it was recorded.
 *
 * @extends AbstractResolver<Option<HookCall>>
 */
final class HookIdCallResolver extends AbstractResolver
{
    /**
     * @param  HookCallResolver<Option<HookCall>>  $call
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(HookCallResolver::FOR_HOOK_ID)]
        private readonly HookCallResolver $call,

    ) {}

    /**
     * The resolver of the call with this hook id.
     */
    public static function of(string $hookId): self
    {
        $selection = new HookIdSelection($hookId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<HookCall>
     */
    protected function resolveValue(): Option
    {
        return $this->call->resolve();
    }
}
