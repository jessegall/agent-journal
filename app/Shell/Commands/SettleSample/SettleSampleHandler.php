<?php

declare(strict_types=1);

namespace App\Shell\Commands\SettleSample;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Data\ExitBranch;
use App\Shell\Data\SampleOutcome;
use App\Shell\Enums\RequestStatus;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\SampleRefused;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SettleSampleHandler implements CommandHandler
{
    public function __construct(
        #[Resolver(lock: true)]
        private ShellRequestResolver $shellRequestResolver,
        #[Resolver]
        private ProcessRunResolver $processRunResolver,
    ) {}

    /**
     * @throws SampleRefused
     * @throws RequestTransitionRefused
     */
    public function handle(SettleSampleCommand $command): SampleOutcome
    {
        $request = $this->shellRequestResolver->forChange($command->shellRequestId)->one()->resolve();

        if ($request->status !== RequestStatus::CapturingSample) {
            throw SampleRefused::notReady($request->nextStep->command);
        }

        $permit = EvidencePermit::query()
            ->sampling($request)
            ->newestConsumedFirst()
            ->firstOrFail();

        $run = $this->processRunResolver->ownedWithId($request->actor(), $permit->process_run_id)->one()->resolve();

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
    private function unsampledStatuses(ShellRequest $request, EvidencePermit $permit): array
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
