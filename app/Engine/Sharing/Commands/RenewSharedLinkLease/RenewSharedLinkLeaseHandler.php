<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\RenewSharedLinkLease;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Enums\SharedLinkEndReason;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Sharing\Models\SharedLinkLease;
use App\Engine\Sharing\ReaderRules;

#[Handles(RenewSharedLinkLeaseCommand::class)]
final readonly class RenewSharedLinkLeaseHandler extends CommandHandler
{
    public function __construct(private RecordTypeRegistry $records, private ReaderRules $rules) {}

    /**
     * Renews the lease with the types that can be shared now and the writer as it is. Ends the links of an address it
     * replaces and of copies that are no longer safe, and drops the reviews another writer made.
     */
    public function handle(RenewSharedLinkLeaseCommand $command): void
    {
        $before = SharedLinkLease::current();
        $rules = $this->rules->number();

        $renewed = SharedLinkLease::renew(
            $command->address,
            $this->records->shareableTypes(),
            $rules,
            ReaderRules::OLDEST_SAFE_COPY,
            $command->viewerBuild,
            $command->seconds,
            $command->revision,
        );

        if (! $renewed) {
            return;
        }

        foreach ($before as $lease) {
            $this->closeWhatNoLongerHolds($lease, $command->address->origin, $rules);
        }
    }

    /**
     * Ends and drops what the lease before this renewal allowed and this one does not.
     */
    private function closeWhatNoLongerHolds(SharedLinkLease $before, string $origin, string $rules): void
    {
        if ($before->oldest_safe_copy !== null && $before->oldest_safe_copy < ReaderRules::OLDEST_SAFE_COPY) {
            $unsafe = SharedLink::query()->showingUnsafe(ReaderRules::OLDEST_SAFE_COPY);

            SharedLink::endAll($unsafe, SharedLinkEndReason::Updated);

            SharedCopy::dropReviewsOf(
                SharedCopy::query()->where('safety_number', '<', ReaderRules::OLDEST_SAFE_COPY),
            );
        }

        // A review another writer made cannot be approved.
        if ($before->writer_rules !== null && $before->writer_rules !== $rules) {
            SharedCopy::dropReviewsOf(SharedCopy::query()->where('writer_rules', '!=', $rules));
        }

        if ($before->origin !== null && $before->origin !== $origin) {
            SharedLink::endAll(SharedLink::query()->awayFrom($origin), SharedLinkEndReason::AddressLeft);

            SharedCopy::dropReviewsOf(SharedCopy::query()->where('origin', '!=', $origin));
        }
    }
}
