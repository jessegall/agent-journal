<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\RequestShare;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Concerns\LocksShareInstallation;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Exceptions\ShareQuotaReached;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\ShareProposal;
use App\Deprecated\Sharing\Support\ShareProposalStatus;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use App\Deprecated\Sharing\Commands\RequestShare\RequestShareCommand;

/**
 * Checks the root is a shareable type the agent may read now, then, under the installation lock, counts the open
 * proposals and writes the proposal with its audit.
 *
 * @deprecated
 */
final readonly class RequestShareHandler extends SharingCommandHandler
{
    use LocksShareInstallation;

    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private ShareResolver $shares,

        // ----------[ Dependencies ]----------

        private RecordRegistry $records,
        private ShareRecordRegistry $shareable,

    ) {}

    public function handle(RequestShareCommand $command): ShareProposalStatus
    {
        $agent = $command->actor();
        $root = $command->root;

        $rootOwner = $this->readableRootOwner($root);

        $this->assertProposalSlotFree();

        $expiry = CarbonImmutable::now()->addDays(Share::PROPOSAL_DAYS);
        $proposal = Share::create($root, $rootOwner, $expiry, new ShareProposal($agent));

        $proposal->createShareAudit(ShareAuditType::Created, $agent, null);

        return $proposal->proposalStatus;
    }

    private function readableRootOwner(RecordIdentity $root): ProjectOwner
    {
        $this->shareable->requireShareable($root->type);
        $this->records->requireReadable($root);

        return $this->shareable->ownerOf($root);
    }

    private function assertProposalSlotFree(): void
    {
        $this->lockedInstallation();

        if ($this->shares->proposedNow()->resolve()->count() >= Share::PROPOSED_LIMIT) {
            throw ShareQuotaReached::forProposals(Share::PROPOSED_LIMIT);
        }
    }
}
