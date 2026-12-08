<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Dtos\Support\SupervisorRunSelection;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The unfinished gateway operations another run than this one claimed, locked for a change.
 *
 * @extends AbstractResolver<Collection<int, ShareGatewayOperation>>
 */
final class StrayOperationResolver extends AbstractResolver
{
    /**
     * @param  ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>>  $operations
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Scoped(ShareGatewayOperationResolver::UNFINISHED), Scoped(ShareGatewayOperationResolver::CLAIMED_BY_OTHER_THAN)]
        private readonly ShareGatewayOperationResolver $operations,

    ) {}

    /**
     * The resolver of the operations other runs than this one hold.
     */
    public static function outside(string $runId): self
    {
        $selection = new SupervisorRunSelection($runId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, ShareGatewayOperation>
     */
    protected function resolveValue(): Collection
    {
        return $this->operations->resolve();
    }
}
