<?php

declare(strict_types=1);

namespace App\Problems;

use App\Accounts\Enums\CommandEntry;
use App\Bus\Contracts\JournalCommands;
use App\Hosts\Commands\UpgradeIdleHost\UpgradeIdleHostCommand;
use App\Hosts\HostUpgradePlans;
use App\Models\Hosts\HostInstruction;
use App\Models\Problems\Problem;
use App\Models\Projects\Host;
use App\Problems\Enums\ProblemRepairTrigger;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemRepairIntent;
use App\Problems\Values\ProblemVersion;
use Carbon\CarbonImmutable;

/**
 * The one remedy the journal runs: the signed upgrade of an idle host on an older release. The owner's Fix and a
 * queued claim meet in accept() once the host and the problem are locked, so one attempt places one instruction.
 */
final readonly class ProblemRepairs
{
    private const string TRUSTED_ENTRY = 'problem host upgrade';

    public function __construct(
        private LockedProblemTargets $targets,
        private ProblemPreferences $preferences,
        private HostUpgradePlans $plans,
        private JournalCommands $journal,
    ) {}

    /**
     * The owner pressed Fix on the version they saw.
     *
     * @throws ProblemRefused
     */
    public function start(ProblemVersion $shown, string $key, CarbonImmutable $now): void
    {
        $target = $this->targets->lockFor($shown->id);
        $target->problem->assertCurrent($shown->version);
        $this->accept($target, $key, ProblemRepairTrigger::Owner, $now);
    }

    /**
     * Claims the queued repair of this key; one that changed fingerprint or that the owner's choices refuse now is
     * released instead, and a key that is no longer queued changes nothing.
     *
     * @throws ProblemRefused
     */
    public function claim(string $problemId, string $intentKey, CarbonImmutable $now): void
    {
        $target = $this->targets->lockFor($problemId);
        $problem = $target->problem;
        $intent = $problem->queuedIntent();

        if ($intent === null || $intent->key !== $intentKey) {
            return;
        }

        if ($intent->fingerprint !== $problem->fingerprint || ! $this->preferences->allowsClaim($problem, $intent)) {
            $problem->releaseQueue();

            return;
        }

        $this->accept($target, $intent->key, $intent->trigger, $now);
    }

    /**
     * Queues the journal's own repair of a problem it may fix without asking, while the host it is about is idle and
     * can take the release; the queued problem never shows as an open warning.
     */
    public function queueAutomatic(Problem $problem, CarbonImmutable $now): void
    {
        $subject = $problem->observation->subject;
        $release = $problem->observation->targetRelease;

        if ($subject->type !== ProblemType::HostRelease || $release === null || ! $problem->canFixAutomatically()) {
            return;
        }

        $host = Host::query()->whereKey($subject->id)->first();

        if ($host === null || ! $this->plans->canUpgradeIdle($host, $release)) {
            return;
        }

        if ($this->preferences->allowsAutomaticRepair($problem)) {
            $key = "automatic:{$problem->id}:{$now->getTimestamp()}";
            $intent = new ProblemRepairIntent($key, $problem->fingerprint, ProblemRepairTrigger::Automatic);
            $problem->queueRepair($intent);
        }
    }

    /**
     * Settles a repair no terminal fact settled: the host no longer awaits this attempt's instruction, so the attempt
     * ended without its release being confirmed.
     */
    public function settleIfDue(Problem $problem, ?HostInstruction $awaited): void
    {
        if (! $problem->isFixing() || $awaited?->id === $problem->repair_instruction_id) {
            return;
        }

        $problem->failRepair('The upgrade ended before the host reported its new release.');
    }

    /**
     * @throws ProblemRefused
     */
    private function accept(
        LockedProblemTarget $target,
        string $key,
        ProblemRepairTrigger $trigger,
        CarbonImmutable $now,
    ): void {
        $problem = $target->problem;
        $this->preferences->assertMayFix($problem);
        $release = $target->release();
        $instructionId = $this->journal->runAsJournal(
            CommandEntry::HostControl,
            self::TRUSTED_ENTRY,
            new UpgradeIdleHostCommand($target->host->id, $release),
        );
        $problem->beginRepair($key, $instructionId, $release, $trigger, $now);
    }
}
