<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers;

use App\Deprecated\Resolvers\Shell\ShellReceiptResolver;
use App\Deprecated\Shell\Dtos\Support\CallerRequestSelection;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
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

        #[Optional]
        private readonly ShellReceiptResolver $receipt,

        // ----------[ Dependencies ]----------

        private readonly CallerRequestSelection $page,

    ) {}

    /**
     * The resolver of the selection's receipt.
     */
    public static function of(CallerRequestSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<ShellReceipt>
     */
    protected function resolveValue(): Option
    {
        return $this->receipt->ofCaller($this->page->caller)->ofRequest($this->page->command, $this->page->requestKey)->resolve();
    }
}
