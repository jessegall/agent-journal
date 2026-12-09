<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Dtos\Support\OperationSelection;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The newest still open shell request of this operation; none while none is open.
 *
 * @extends AbstractResolver<Option<ShellRequest>>
 */
final class PendingOperationRequestResolver extends AbstractResolver
{
    /**
     * @param  ShellRequestResolver<Option<ShellRequest>>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        #[Scoped(ShellRequestResolver::STILL_OPEN)]
        #[Scoped(ShellRequestResolver::NEWEST_FIRST)]
        #[Scoped(ShellRequestResolver::WITH_OPERATION)]
        private readonly ShellRequestResolver $request,

    ) {}

    /**
     * The resolver of the operation's newest open request.
     */
    public static function of(string $operation): self
    {
        $selection = new OperationSelection($operation);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ShellRequest>
     */
    protected function resolveValue(): Option
    {
        return $this->request->resolve();
    }
}
