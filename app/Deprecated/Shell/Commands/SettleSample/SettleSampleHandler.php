<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\SettleSample;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Data\SampleOutcome;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Exceptions\SampleRefused;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Shell\Commands\SettleSample\SettleSampleCommand;

/**
 * @deprecated
 */
final readonly class SettleSampleHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('project')]
        private ShellRequestResolver $request,

    ) {}

    /**
     * @throws SampleRefused
     * @throws RequestTransitionRefused
     */
    public function handle(SettleSampleCommand $command): SampleOutcome
    {
        $request = $this->request->byId($command->shellRequestId)->resolve();

        $this->assertCaptureReady($request);

        $permit = $request->consumedSamplingPermitsNewestFirst->firstOrFail();

        $run = ProcessRunResolver::one($permit->process_run_id)->resolve();

        $this->assertRunEnded($run);
        $this->settleEvidence($request, $run);

        $unsampled = $this->unsampledStatuses($request, $permit);

        return new SampleOutcome($request->status, $run->id, $unsampled);
    }

    /**
     * @return list<int>
     */
    private function unsampledStatuses(ShellRequest $request, EvidencePermit $permit): array
    {
        $statuses = [];
        $endCodes = $request->sampledEndCodes();

        foreach ($permit->candidate_rules as $rule) {
            foreach ($rule->contracts as $contract) {
                foreach ($contract->exits->branchesMissing($endCodes) as $branch) {
                    $statuses[] = $branch->status;
                }
            }
        }

        return $statuses;
    }

    private function assertCaptureReady(ShellRequest $request): void
    {
        if ($request->status !== RequestStatus::CapturingSample) {
            throw SampleRefused::notReady($request->next_step->command);
        }
    }

    private function assertRunEnded(ProcessRun $run): void
    {
        if (! $run->hasEnded()) {
            throw SampleRefused::stillRunning($run->id);
        }
    }

    private function settleEvidence(ShellRequest $request, ProcessRun $run): void
    {
        if ($run->hasCompleteEvidence()) {
            $request->finishSample();
        } else {
            $request->retrySample();
        }
    }
}
