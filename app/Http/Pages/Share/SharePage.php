<?php

declare(strict_types=1);

namespace App\Http\Pages\Share;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Share\Resolvers\ShareAuditResolver;
use App\Http\Pages\Share\Resolvers\ShareControlsResolver;
use App\Http\Pages\Share\Resolvers\ShareDetailsResolver;
use App\Http\Pages\Share\Resolvers\ShareIdResolver;
use App\Http\Pages\Share\Resolvers\ShareIsProposalResolver;
use App\Http\Pages\Share\Resolvers\ShareNumberResolver;
use App\Http\Pages\Share\Resolvers\ShareRecordTypeResolver;
use App\Http\Pages\Share\Resolvers\ShareRuntimeResolver;
use App\Http\Pages\Share\Resolvers\ShareStatusResolver;
use App\Http\Pages\Share\Resolvers\ShareTabResolver;
use App\Http\View\Sharing\ShareDetailsView;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Data\ShareControlsPartData;
use App\Sharing\Data\ShareRuntimeData;
use App\Sharing\Enums\ShareStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One share on its own page: whether it is a proposal, its number, state and record type, what the viewer may do with
 * it, how its tunnel runs, the tab it was opened at, and that tab's content, its details or a page of its audit.
 */
#[TypeScript]
final class SharePage extends PageObject
{
    public const string COMPONENT = 'sharing/Share';

    public function __construct(
        #[Resolver(ShareIsProposalResolver::class)]
        public readonly bool $isProposal,
        #[Resolver(ShareNumberResolver::class)]
        public readonly int $number,
        #[Resolver(ShareStatusResolver::class)]
        public readonly ShareStatus $status,
        #[Resolver(ShareRecordTypeResolver::class)]
        public readonly string $recordType,
        #[Resolver(ShareIdResolver::class), Ulid]
        public readonly string $shareId,
        #[Resolver(ShareTabResolver::class)]
        public readonly string $tab,
        #[Resolver(ShareControlsResolver::class)]
        public readonly ShareControlsPartData $controls,
        #[Resolver(ShareRuntimeResolver::class)]
        public readonly ShareRuntimeData $runtime,
        #[Resolver(ShareDetailsResolver::class)]
        public readonly ShareDetailsView|Optional $details,
        #[Resolver(ShareAuditResolver::class)]
        public readonly ShareAuditData|Optional $audit,
    ) {}

    public function title(): string
    {
        return ($this->isProposal ? 'Proposal ' : 'Share ').$this->number;
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
