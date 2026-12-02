<?php

declare(strict_types=1);

namespace App\Shell\Commands\SettleSample;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Shell\Data\ExitBranch;
use App\Shell\Data\SampleOutcome;
use App\Shell\Enums\RequestStatus;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\SampleRefused;
use App\Shell\Models\CommandRequest;
use App\Shell\Models\EvidencePermit;

final readonly class SettleSampleHandler implements CommandHandler
{
    /**
     * @throws SampleRefused
     * @throws RequestTransitionRefused
     */
    public function handle(SettleSampleCommand $command): SampleOutcome
    {
        $request = CommandRequest::findLockedForChange($command->commandRequestId);

        if ($request->status !== RequestStatus::CapturingSample) {
            throw SampleRefused::notReady($request->nextStep->command);
        }

        $permit = EvidencePermit::query()
            ->sampling($request)
            ->newestConsumedFirst()
            ->firstOrFail();

        $run = ProcessRun::query()->ownedBy($request->actor())->findOrFail($permit->process_run_id);

        if (! $run->hasEnded()) {
            throw SampleRefused::stillRunning($run->id);
        }

        if ($run->hasCompleteEvidence()) {
            $request->finishSample();
        } else {
            $request->retrySample();
        }

        return new SampleOutcome($request->status, $run->id, $this->unsampledStatuses($request, $permit));
    }

    /**
     * @return list<int>
     */
    private function unsampledStatuses(CommandRequest $request, EvidencePermit $permit): array
    {
        $statuses = [];

        foreach ($permit->candidate_rules as $rule) {
            foreach ($rule->contracts as $contract) {
                $branches = $request->unsampledBranches($contract->exits);

                $statuses = [
                    ...$statuses,
                    ...array_map(fn (ExitBranch $branch) => $branch->status, $branches),
                ];
            }
        }

        return $statuses;
    }
}
