<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Shell;

use App\Deprecated\Shell\Dtos\Support\CallerRequestSelection;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Resolvers\Shell\ShellReceiptResolver;

/**
 * The receipt the caller wrote in its own session for a command under a request key, locked for the command that
 * writes or replays it; none before it ran.
 *
 * @extends AbstractResolver<Option<ShellReceipt>>
 *
 * @deprecated
 */
final class LockedCallerReceiptResolver extends AbstractResolver
{
    /**
     * @param  ShellReceiptResolver<Option<ShellReceipt>>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private readonly ShellReceiptResolver $receipt,

        // ----------[ Dependencies ]----------

        private readonly CallerRequestSelection $page,

    ) {}

    /**
     * The resolver of the selection's receipt, locked.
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
