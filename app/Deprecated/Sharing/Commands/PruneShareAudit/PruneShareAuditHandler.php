<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\PruneShareAudit;

use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareAudit;
use App\Deprecated\Sharing\Support\AuditPruning;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use App\Deprecated\Sharing\Commands\PruneShareAudit\PruneShareAuditCommand;

/**
 * Locks a batch of the shares holding audit rows past retention, adds each share's removed reads, denials and life
 * steps to its totals with the time of pruning, and removes the rows. A run with nothing to
 * prune writes nothing.
 *
 * @deprecated
 */
final readonly class PruneShareAuditHandler extends SharingCommandHandler
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('auditsPastRetention')]
        private ShareResolver $shares,

    ) {}

    public function handle(PruneShareAuditCommand $command): AuditPruning
    {
        $now = CarbonImmutable::now();
        $due = $this->shares->holdingAuditsPastRetention()->resolve()->values();
        $batch = $due->take(ShareAudit::PRUNE_BATCH);

        if ($batch->isEmpty()) {
            return new AuditPruning(0, false);
        }

        $pruned = $batch->sum(fn (Share $share) => $this->pruneAuditsOf($share, $now));

        return new AuditPruning($pruned, count($due) > ShareAudit::PRUNE_BATCH);
    }

    /**
     * Adds the share's audit rows past retention to its totals and removes them; answers how many it removed.
     */
    private function pruneAuditsOf(Share $share, CarbonImmutable $now): int
    {
        $audits = $share->auditsPastRetention;
        $types = $audits->pluck('type')->all();

        $allowed = count(array_filter($types, $this->isAllowedRead(...)));
        $refused = count(array_filter($types, $this->isRefusedRead(...)));
        $share->countPruned($allowed, $refused, count($types) - $allowed - $refused, $now);

        foreach ($audits as $audit) {
            $share->deleteShareAudit($audit->id);
        }

        return count($types);
    }

    private function isAllowedRead(ShareAuditType $type): bool
    {
        return $type === ShareAuditType::ReadAllowed;
    }

    private function isRefusedRead(ShareAuditType $type): bool
    {
        return $type === ShareAuditType::ReadRefused;
    }
}
