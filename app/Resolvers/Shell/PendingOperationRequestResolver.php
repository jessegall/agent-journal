<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Dtos\Support\OperationSelection;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The newest still open shell request of this operation; none while none is open.
 *
 * @extends AbstractResolver<Option<ShellRequest>>
 *
 * @deprecated
 */
final class PendingOperationRequestResolver extends AbstractResolver
{
    /**
     * @param  ShellRequestResolver<Option<ShellRequest>>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private readonly OperationSelection $page,

    ) {}

    /**
     * The resolver of the operation's newest open request.
     */
    public static function of(string $operation): self
    {
        $selection = new OperationSelection($operation);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<ShellRequest>
     */
    protected function resolveValue(): Option
    {
        return $this->request->stillOpen()->newestFirst()->withOperation($this->page->operation)->resolve();
    }
}
