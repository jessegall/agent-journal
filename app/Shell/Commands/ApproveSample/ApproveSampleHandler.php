<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveSample;

use App\Bus\Contracts\CommandHandler;
use App\Processes\EvidenceRunIssuer;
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

/**
 * Issues the one-use permit for the request's exact line, classified with the declaration revision the owner reviewed;
 * a line that stays unknown or needs more than the runner's role is refused, as is a declaration without effects.
 */
final readonly class ApproveSampleHandler implements CommandHandler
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
    public function handle(ApproveSampleCommand $command): EvidencePermit
    {
        $request = $this->request->resolve();

        if ($this->hasChangedSource($command, $request)) {
            throw SampleRefused::otherCommand($request->id);
        }

        $declaration = $this->declarationFor($request, $command->expectedRevision);
        $permit = $this->evidence->issueForRequest($request, $declaration->payload);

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
        \App\Shell\Commands\ApproveSample\ApproveSampleCommand $command,
        \App\Shell\Models\ShellRequest $request,
    ): bool
    {
        return $command->commandDigest !== $request->source_digest;
    }

    private function hasChangedRevision(int $currentRevision, int $revision): bool
    {
        return $currentRevision !== $revision;
    }
}
