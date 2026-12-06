<?php

declare(strict_types=1);

namespace App\Shell\Commands\SettleSample;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Resolvers\Shell\EvidencePermitResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Data\SampleOutcome;
use App\Shell\Enums\RequestStatus;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\SampleRefused;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SettleSampleHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ShellRequestResolver $request,

        #[Resolver]
        private ProcessRunResolver $run,

        #[Resolver]
        private SegmentRunResolver $segment,

        #[Resolver]
        private EvidencePermitResolver $permit,

    ) {}

    /**
     * @throws SampleRefused
     * @throws RequestTransitionRefused
     */
    public function handle(SettleSampleCommand $command): SampleOutcome
    {
        $request = $this->request->withIdAndProject($command->shellRequestId)->one()->resolve();

        if ($request->status !== RequestStatus::CapturingSample) {
            throw SampleRefused::notReady($request->nextStep->command);
        }

        $permit = $this->permit->newestConsumedSampling($request)->one()->resolve();

        $run = $this->run->ownedWithId($request->actor(), $permit->process_run_id)->one()->resolve();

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
        $endCodes = $this->segment->sampledEndCodesFor($request)->resolve();

        foreach ($permit->candidate_rules as $rule) {
            foreach ($rule->contracts as $contract) {
                foreach ($contract->exits->branchesMissing($endCodes) as $branch) {
                    $statuses[] = $branch->status;
                }
            }
        }

        return $statuses;
    }
}
