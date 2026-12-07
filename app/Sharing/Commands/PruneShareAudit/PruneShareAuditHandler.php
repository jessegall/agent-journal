<?php

declare(strict_types=1);

namespace App\Sharing\Commands\PruneShareAudit;

use App\Actors\ActorReference;
use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sharing\ShareAuditResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Sharing\Support\AuditPruning;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(ShareAudit::class, new PredicateScope('pruneBatch'))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::ShareGateway, 'sharing supervisor')]

/**
 * Locks the shares of the rows past retention by id, adds each share's removed reads, denials and life steps to its
 * totals with the time of pruning, removes the rows and records one AuditPruned fact for the run. A run with nothing to
 * prune writes nothing.
 */
final readonly class PruneShareAuditHandler extends SharingCommandHandler
{
    /**
     * @param  ShareAuditResolver<Collection<int, ShareAudit>>  $audits
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private ShareAuditResolver $audits,

    ) {}

    public function handle(PruneShareAuditCommand $command): AuditPruning
    {
        $now = CarbonImmutable::now();
        $due = $this->audits->resolve()->values();
        $batch = $due->take(ShareAudit::PRUNE_BATCH);

        if ($batch->isEmpty()) {
            return new AuditPruning(0, false);
        }

        $this->pruneBatch($batch, $now);

        return new AuditPruning(count($batch), count($due) > ShareAudit::PRUNE_BATCH);
    }

    /** @param Collection<int, ShareAudit> $batch */
    private function recordPrunedCounts(Collection $batch, CarbonImmutable $now): void
    {
        $recordsOfShare = [];

        foreach ($batch as $audit) {
            $recordsOfShare[(string) $audit->share_id][] = $audit->type;
        }

        ksort($recordsOfShare);

        foreach ($recordsOfShare as $shareId => $types) {
            $allowedReads = array_filter($types, fn (ShareAuditType $type) => $type === ShareAuditType::ReadAllowed);
            $refusedReads = array_filter($types, fn (ShareAuditType $type) => $type === ShareAuditType::ReadRefused);
            $allowed = count($allowedReads);
            $refused = count($refusedReads);
            Share::ownedForUpdate($shareId)->countPruned($allowed, $refused, count($types) - $allowed - $refused, $now);
        }
    }

    /** @param Collection<int, ShareAudit> $batch */
    private function pruneBatch(Collection $batch, CarbonImmutable $now): void
    {
        $this->recordPrunedCounts($batch, $now);

        foreach ($batch as $audit) {
            $audit->prune();
        }

        ShareAudit::createForSetup(ShareAuditType::AuditPruned, ActorReference::system(), (string) count($batch));
    }
}
