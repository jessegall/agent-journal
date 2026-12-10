<?php

declare(strict_types=1);

namespace App\Shell\Commands\StartSample;

use App\Access\OutputPolicy;
use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Contracts\CommandClassifier;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandPermissionQuery;
use App\Processes\Concerns\IssuesEvidenceRuns;
use App\Processes\ExecutionPlanner;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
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
use App\Support\Syntax\TreeParser;
use App\Support\Time\Contracts\VerificationTiming;
use PhpOption\Option;

/**
 * Starts the request's approved sample as an evidence-only run and records that the request is capturing it. Before
 * the owner approved a sample there is nothing to start, and the answer names the step that waits.
 */
final readonly class StartSampleHandler implements CommandHandler
{
    use IssuesEvidenceRuns;

    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('shellRequestId'), Lock, Load('project')]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private TreeParser $syntax,
        private CommandClassifier $classifier,
        private ExecutionPlanner $planner,
        private OutputPolicy $outputPolicy,
        private CommandPermissionQuery $commandPermissions,
        private VerificationTiming $verificationTiming,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * @throws SampleRefused
     * @throws EvidencePermitRefused
     * @throws RequestTransitionRefused
     */
    public function handle(StartSampleCommand $command): ProcessRun
    {
        $request = $this->request->resolve();

        $found = $request->lockedPermit($command->permitId);

        if ($this->hasExistingSample($found, $command)) {
            $runId = $found->get()->process_run_id;

            return ProcessRunResolver::one((string) $runId)->resolve();
        }

        if ($this->isSampleUnavailable($found, $request)) {
            throw SampleRefused::notReady($request->next_step->command);
        }

        return $this->startedSample($request, $found->get(), $command);
    }

    /**
     * Starts the sample run under the permit and moves the request on.
     */
    private function startedSample(ShellRequest $request, EvidencePermit $permit, StartSampleCommand $command): ProcessRun
    {
        $run = $this->startEvidenceRun($permit, $command->actor(), $command->requestKey);
        $request->startSample();

        return $run;
    }

    /** @param  \PhpOption\Option<*>  $found */
    private function hasExistingSample(
        Option $found,
        StartSampleCommand $command,
    ): bool {
        return $found->isDefined() && $found->get()->wasStartedBy($command->requestKey);
    }

    /** @param  \PhpOption\Option<*>  $found */
    private function isSampleUnavailable(Option $found, ShellRequest $request): bool
    {
        return $found->isEmpty() || $request->status !== RequestStatus::ReadyForSample;
    }
}
