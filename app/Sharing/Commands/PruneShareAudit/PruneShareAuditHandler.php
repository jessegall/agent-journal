<?php

declare(strict_types=1);

namespace App\Sharing\Commands\PruneShareAudit;

use App\Actors\ActorReference;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Sharing\Support\AuditPruning;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Locks a batch of the shares holding audit rows past retention, adds each share's removed reads, denials and life
 * steps to its totals with the time of pruning, removes the rows and records one AuditPruned fact for the run. A run
 * with nothing to prune writes nothing.
 */
final readonly class PruneShareAuditHandler extends SharingCommandHandler
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('auditsPastRetention'), Scoped(ShareResolver::HOLDING_AUDITS_PAST_RETENTION)]
        private ShareResolver $shares,

    ) {}

    public function handle(PruneShareAuditCommand $command): AuditPruning
    {
        $now = CarbonImmutable::now();
        $due = $this->shares->resolve()->values();
        $batch = $due->take(ShareAudit::PRUNE_BATCH);

        if ($batch->isEmpty()) {
            return new AuditPruning(0, false);
        }

        $pruned = $batch->sum(fn (Share $share) => $this->pruneAuditsOf($share, $now));

        ShareAudit::createForSetup(ShareAuditType::AuditPruned, ActorReference::system(), (string) $pruned);

        return new AuditPruning($pruned, count($due) > ShareAudit::PRUNE_BATCH);
    }

    /**
     * Adds the share's audit rows past retention to its totals and removes them; answers how many it removed.
     */
    private function pruneAuditsOf(Share $share, CarbonImmutable $now): int
    {
        $audits = $share->auditsPastRetention;
        $types = $audits->pluck('type')->all();

        $allowed = count(array_filter($types, self::isAllowedRead(...)));
        $refused = count(array_filter($types, self::isRefusedRead(...)));
        $share->countPruned($allowed, $refused, count($types) - $allowed - $refused, $now);

        foreach ($audits as $audit) {
            $audit->prune();
        }

        return count($types);
    }

    private static function isAllowedRead(ShareAuditType $type): bool
    {
        return $type === ShareAuditType::ReadAllowed;
    }

    private static function isRefusedRead(ShareAuditType $type): bool
    {
        return $type === ShareAuditType::ReadRefused;
    }
}
