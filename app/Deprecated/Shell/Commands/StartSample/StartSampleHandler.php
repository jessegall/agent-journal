<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\StartSample;

use App\Deprecated\Access\OutputPolicy;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Contracts\CommandPermissionQuery;
use App\Deprecated\Processes\Concerns\IssuesEvidenceRuns;
use App\Deprecated\Processes\ExecutionPlanner;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Exceptions\EvidencePermitRefused;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Exceptions\SampleRefused;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Syntax\TreeParser;
use App\Deprecated\Support\Time\Contracts\VerificationTiming;
use PhpOption\Option;
use App\Deprecated\Shell\Commands\StartSample\StartSampleCommand;

/**
 * Starts the request's approved sample as an evidence-only run and records that the request is capturing it. Before
 * the owner approved a sample there is nothing to start, and the answer names the step that waits.
 *
 * @deprecated
 */
final readonly class StartSampleHandler implements CommandHandler
{
    use IssuesEvidenceRuns;

    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('project')]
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
        $request = $this->request->byId($command->shellRequestId)->resolve();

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
