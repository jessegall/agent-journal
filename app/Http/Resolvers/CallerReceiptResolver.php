<?php

declare(strict_types=1);

namespace App\Http\Resolvers;

use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Dtos\Support\CallerRequestSelection;
use App\Shell\Models\ShellReceipt;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The receipt the caller wrote in its own session for a command under a request key; none before it ran.
 *
 * @extends AbstractResolver<Option<ShellReceipt>>
 */
final class CallerReceiptResolver extends AbstractResolver
{
    /**
     * @param  ShellReceiptResolver<Option<ShellReceipt>>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ShellReceiptResolver::OF_CALLER, ShellReceiptResolver::OF_REQUEST)]
        private readonly ShellReceiptResolver $receipt,

    ) {}

    /**
     * The resolver of the selection's receipt.
     */
    public static function of(CallerRequestSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ShellReceipt>
     */
    protected function resolveValue(): Option
    {
        return $this->receipt->resolve();
    }
}
