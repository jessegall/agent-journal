<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Actors\Contracts\CurrentActor;
use App\Http\Components\Slot\SlotReference;
use App\Http\Pages\Sharing\Partials\Controls;
use App\Http\Pages\Sharing\Partials\Runtime;
use App\Http\Pages\Sharing\Resolvers\Support\ShareRead;
use App\Sharing\Data\ShareRuntimeData;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Support\ShareLinkReader;
use App\Support\ClientDeclarations;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

final readonly class ShowBuilder implements ContextPageBuilder
{
    public const string PAGE = 'sharing.share';

    public function __construct(
        private ClientDeclarations $declarations,
        private ShareRead $shares,
        private CurrentActor $actors,
        private ShareLinkReader $links,
    ) {}

    public function build(SurfaceContext $context): Show
    {
        $share = $this->shares->forVisit($context);
        $slot = $this->declarations->page(self::PAGE)->page->componentSlots[0];
        $title = ($share->status === ShareStatus::Proposed ? 'Proposal' : 'Share')." {$share->number}";

        return Show::from([
            'key' => 'share',
            'title' => $title,
            'state' => $share->status->value,
            'summary' => "A share of a {$share->root_type}.",
            'body' => SlotReference::forSlot('body', $slot, $context->window),
            'controls' => Controls::from([
                'key' => 'controls',
                'props' => [
                    'id' => $share->id,
                    'status' => $share->status,
                    'canReveal' => $this->links->linkFor($this->actors->actor(), $share->id)->isDefined(),
                    'canRetry' => $share->status->canRetry() && $share->expires_at->isFuture(),
                    'canRevoke' => ! $share->status->isTerminal(),
                ],
            ]),
            'runtime' => Runtime::from(['key' => 'runtime', 'props' => ShareRuntimeData::fromShare($share)]),
        ]);
    }
}
