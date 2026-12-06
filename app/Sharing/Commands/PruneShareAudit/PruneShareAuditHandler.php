<?php

declare(strict_types=1);

namespace App\Sharing\Commands\PruneShareAudit;

use App\Actors\ActorReference;
use App\Bus\Attributes\QueriesModelDirectly;
use App\Resolvers\Sharing\ShareAuditResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Sharing\Support\AuditPruning;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Locks the shares of the rows past retention by id, adds each share's removed reads, denials and life steps to its
 * totals with the time of pruning, removes the rows and records one AuditPruned fact for the run. A run with nothing to
 * prune writes nothing.
 */
#[QueriesModelDirectly]
final readonly class PruneShareAuditHandler extends SharingCommandHandler
{
    private const int MOST_PER_RUN = 100;

    /**
     * @param  ShareAuditResolver<ShareAudit>  $audit
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShareAuditResolver $audit,

    ) {}

    public function handle(PruneShareAuditCommand $command): AuditPruning
    {
        $now = CarbonImmutable::now();
        $due = $this->audit->pastRetention($now, self::MOST_PER_RUN + 1)->many()->resolve()->values();
        $batch = $due->take(self::MOST_PER_RUN);

        if ($batch->isEmpty()) {
            return new AuditPruning(0, false);
        }

        $this->recordPrunedCounts($batch, $now);

        $this->removeAll([...$batch->map(fn (ShareAudit $audit) => $audit->id)]);
        ShareAudit::create(null, ShareAuditType::AuditPruned, ActorReference::system(), (string) count($batch));

        return new AuditPruning(count($batch), count($due) > self::MOST_PER_RUN);
    }

    /**
     * Removes these rows for good.
     *
     * @param  list<string>  $ids
     */
    private function removeAll(array $ids): void
    {
        ShareAudit::query()->whereKey($ids)->delete();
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
}
