<?php

declare(strict_types=1);

namespace App\Shell\Commands\SettleSample;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Data\SampleOutcome;
use App\Shell\Enums\RequestStatus;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\SampleRefused;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SettleSampleHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('shellRequestId'), Lock, Load('project')]
        private ShellRequestResolver $request,

        #[Resolver]
        private SegmentRunResolver $run,

    ) {}

    /**
     * @throws SampleRefused
     * @throws RequestTransitionRefused
     */
    public function handle(SettleSampleCommand $command): SampleOutcome
    {
        $request = $this->request->resolve();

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
        $endCodes = $this->run->sampledEndCodesFor($request)->resolve();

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
