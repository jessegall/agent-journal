<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Dtos\Support\RunSelection;
use App\Processes\Models\ResultReceipt;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The segment run's current result receipt, locked for a change; none before one is published.
 *
 * @extends AbstractResolver<Option<ResultReceipt>>
 */
final class LockedSegmentReceiptResolver extends AbstractResolver
{
    /**
     * @param  ResultReceiptResolver<Option<ResultReceipt>>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(ResultReceiptResolver::CURRENT), Scoped(ResultReceiptResolver::OF_SEGMENT_RUN)]
        private readonly ResultReceiptResolver $receipt,

    ) {}

    /**
     * The resolver of the segment's current receipt.
     */
    public static function of(string $runId): self
    {
        $selection = new RunSelection($runId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ResultReceipt>
     */
    protected function resolveValue(): Option
    {
        return $this->receipt->resolve();
    }
}
