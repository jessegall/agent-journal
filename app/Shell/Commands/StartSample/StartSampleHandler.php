<?php

declare(strict_types=1);

namespace App\Shell\Commands\StartSample;

use App\Bus\Contracts\CommandHandler;
use App\Processes\EvidenceRunIssuer;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Enums\RequestStatus;
use App\Shell\Exceptions\EvidencePermitRefused;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\SampleRefused;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Starts the request's approved sample as an evidence-only run and records that the request is capturing it. Before
 * the owner approved a sample there is nothing to start, and the answer names the step that waits.
 */
final readonly class StartSampleHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('shellRequestId'), Lock, Load('project')]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private EvidenceRunIssuer $evidence,

    ) {}

    /**
     * @throws SampleRefused
     * @throws EvidencePermitRefused
     * @throws RequestTransitionRefused
     */
    public function handle(StartSampleCommand $command): string
    {
        $request = $this->request->resolve();

        $found = $request->lockedPermit($command->permitId);

        if ($found->isDefined() && $found->get()->wasStartedBy($command->requestKey)) {
            return (string) $found->get()->process_run_id;
        }

        if ($found->isEmpty() || $request->status !== RequestStatus::ReadyForSample) {
            throw SampleRefused::notReady($request->nextStep->command);
        }

        return $this->startedSample($request, $found->get(), $command);
    }

    /**
     * Starts the sample run under the permit and moves the request on; answers the run's id.
     */
    private function startedSample(ShellRequest $request, EvidencePermit $permit, StartSampleCommand $command): string
    {
        $run = $this->evidence->start($permit, $command->actor(), $command->requestKey);
        $request->startSample();

        return $run->getKey();
    }
}
