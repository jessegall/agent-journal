<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveSample;

use App\Bus\Contracts\CommandHandler;
use App\Processes\EvidenceRunIssuer;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Resolvers\Shell\RuleProposalRevisionResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Exceptions\EvidencePermitRefused;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\SampleRefused;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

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

        #[Locked]
        private ShellRequestResolver $request,

        #[Resolver]
        private RuleProposalResolver $proposal,

        #[Resolver]
        private RuleProposalRevisionResolver $revision,

        // ----------[ Dependencies ]----------

        private EvidenceRunIssuer $evidence,

    ) {}

    /**
     * @throws SampleRefused
     * @throws EvidencePermitRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ApproveSampleCommand $command): string
    {
        $request = $this->request->withIdAndProject($command->shellRequestId)->one()->resolve();

        if ($command->commandDigest !== $request->source_digest) {
            throw SampleRefused::otherCommand($request->id);
        }

        $declaration = $this->declarationFor($request, $command->expectedRevision);

        $permit = $this->evidence->issueForRequest($request, $declaration->payload);
        $request->approveSample();

        return $permit->getKey();
    }

    private function declarationFor(ShellRequest $request, int $revision): RuleProposalRevision
    {
        $missing = SampleRefused::declarationMissing($request->id, $revision);
        $declaration = $this->revision->replying($request, $revision)->refusing($missing)->one()->resolve();

        $proposal = $this->proposal->one($declaration->rule_proposal_id)->resolve();

        if ($proposal->current_revision !== $revision) {
            throw SampleRefused::stale($request->id, $revision, $proposal->current_revision);
        }

        if ($declaration->payload->classes->isEmpty()) {
            throw SampleRefused::effectsUnknown($request->id);
        }

        return $declaration;
    }
}
