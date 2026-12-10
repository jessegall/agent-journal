<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Shell\Dtos\Support\CallerRequestSelection;
use App\Shell\Models\ShellReceipt;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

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
