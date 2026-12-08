<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RequestShare;

use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\RecordRepository;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Concerns\LocksShareInstallation;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Exceptions\ShareQuotaReached;
use App\Sharing\Models\Share;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Sharing\Support\ShareProposal;
use App\Sharing\Support\ShareProposalStatus;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Checks the root is a shareable type the agent may read now, then, under the installation lock, counts the open
 * proposals and writes the proposal with its audit.
 */
final readonly class RequestShareHandler extends SharingCommandHandler
{
    use LocksShareInstallation;

    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ShareResolver::PROPOSED_NOW)]
        private ShareResolver $shares,

        // ----------[ Dependencies ]----------

        private RecordRepository $records,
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

        if ($this->shares->resolve()->count() >= Share::PROPOSED_LIMIT) {
            throw ShareQuotaReached::forProposals(Share::PROPOSED_LIMIT);
        }
    }
}
