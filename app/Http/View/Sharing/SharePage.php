<?php

declare(strict_types=1);

namespace App\Http\View\Sharing;

use App\Actors\Contracts\CurrentActor;
use App\Http\Requests\Sharing\ShareRequest;
use App\Models\Sharing\Share;
use App\Models\Sharing\ShareMember;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Data\ShareControlsPartData;
use App\Sharing\Data\ShareMemberData;
use App\Sharing\Data\ShareRuntimeData;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Support\ShareAuditReader;
use App\Sharing\Support\ShareLinkReader;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One share on its own page: whether it is a proposal, its number, state and record type, what the viewer may do with
 * it, how its tunnel runs, the tab it was opened at, and that tab's content, its details or a page of its audit.
 */
#[TypeScript]
final class SharePage extends Data
{
    public readonly bool $isProposal;

    public readonly int $number;

    public readonly ShareStatus $status;

    public readonly string $recordType;

    public readonly string $tab;

    public readonly Lazy|ShareControlsPartData $controls;

    public readonly Lazy|ShareRuntimeData $runtime;

    public readonly Lazy|ShareDetailsView|null $details;

    public readonly Lazy|ShareAuditData|null $audit;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ShareRequest::class)]
        public readonly ShareRequest $request,
        #[Hidden, FromContainer(ShareLinkReader::class)]
        public readonly ShareLinkReader $links,
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(ShareAuditReader::class)]
        public readonly ShareAuditReader $audits,
        #[Hidden]
        public readonly Share $share,
    ) {
        $this->isProposal = $this->share->status === ShareStatus::Proposed;
        $this->number = $this->share->number;
        $this->status = $this->share->status;
        $this->recordType = $this->share->root_type;
        $this->tab = $this->request->chosenTab('share');
        $this->controls = Lazy::closure(fn () => $this->resolveControls());
        $this->runtime = Lazy::closure(fn () => ShareRuntimeData::fromShare($this->share));
        $this->details = Lazy::closure(fn () => $this->tab === 'share' ? $this->resolveDetails() : null);
        $this->audit = Lazy::closure(fn () => $this->tab === 'audit' ? $this->resolveAudit() : null);
    }

    // ----------[ Resolvers ]----------

    private function resolveControls(): ShareControlsPartData
    {
        return new ShareControlsPartData(
            $this->share->id,
            $this->share->status,
            $this->links->linkFor($this->actors->actor(), $this->share->id)->isDefined(),
            $this->share->status->canRetry() && $this->share->expires_at->isFuture(),
            ! $this->share->status->isTerminal(),
        );
    }

    private function resolveDetails(): ShareDetailsView
    {
        return new ShareDetailsView(
            $this->share->status->value,
            $this->share->root_type,
            $this->share->gatewayKey(),
            $this->share->expires_at->toIso8601String(),
            array_map(ShareMemberData::fromMember(...), ShareMember::findCurrentOf($this->share)),
        );
    }

    private function resolveAudit(): ShareAuditData
    {
        return ShareAuditData::fromPage($this->audits->page($this->share, $this->request->auditAfter()));
    }
}
