<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveSample;

use App\Access\OutputPolicy;
use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Contracts\CommandClassifier;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandPermissionQuery;
use App\Processes\Concerns\IssuesEvidenceRuns;
use App\Processes\ExecutionPlanner;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Exceptions\EvidencePermitRefused;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\SampleRefused;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Syntax\TreeParser;
use App\Support\Time\Contracts\VerificationTiming;

/**
 * Issues the one-use permit for the request's exact line, classified with the declaration revision the owner reviewed;
 * a line that stays unknown or needs more than the runner's role is refused, as is a declaration without effects.
 */
final readonly class ApproveSampleHandler implements CommandHandler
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
    public function handle(ApproveSampleCommand $command): EvidencePermit
    {
        $request = $this->request->resolve();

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
