<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ApproveSample;

use App\Deprecated\Access\OutputPolicy;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Contracts\CommandPermissionQuery;
use App\Deprecated\Processes\Concerns\IssuesEvidenceRuns;
use App\Deprecated\Processes\ExecutionPlanner;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Exceptions\EvidencePermitRefused;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Exceptions\SampleRefused;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Syntax\TreeParser;
use App\Deprecated\Support\Time\Contracts\VerificationTiming;
use App\Deprecated\Shell\Commands\ApproveSample\ApproveSampleCommand;

/**
 * Issues the one-use permit for the request's exact line, classified with the declaration revision the owner reviewed;
 * a line that stays unknown or needs more than the runner's role is refused, as is a declaration without effects.
 *
 * @deprecated
 */
final readonly class ApproveSampleHandler implements CommandHandler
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
    public function handle(ApproveSampleCommand $command): EvidencePermit
    {
        $request = $this->request->byId($command->shellRequestId)->resolve();

        if ($this->hasChangedSource($command, $request)) {
            throw SampleRefused::otherCommand($request->id);
        }

        $declaration = $this->declarationFor($request, $command->expectedRevision);
        $permit = $this->issueSamplePermit($request, $declaration->payload);

        $request->approveSample();

        return $permit;
    }

    private function declarationFor(ShellRequest $request, int $revision): RuleProposalRevision
    {
        $requestId = $request->id;

        $missing = SampleRefused::declarationMissing($requestId, $revision);
        $declaration = $request->proposalRevisionReplying($revision)->getOrThrow($missing);

        $proposal = $declaration->proposal;

        $currentRevision = $proposal->current_revision;

        if ($this->hasChangedRevision($currentRevision, $revision)) {
            throw SampleRefused::stale($requestId, $revision, $currentRevision);
        }

        if ($declaration->payload->classes->isEmpty()) {
            throw SampleRefused::effectsUnknown($requestId);
        }

        return $declaration;
    }

    private function hasChangedSource(
        ApproveSampleCommand $command,
        ShellRequest $request,
    ): bool {
        return $command->commandDigest !== $request->source_digest;
    }

    private function hasChangedRevision(int $currentRevision, int $revision): bool
    {
        return $currentRevision !== $revision;
    }
}
