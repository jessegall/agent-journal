<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Resolvers;

use App\Http\Components\Component\Component;
use App\Http\Components\Tabs\PublicationTab;
use App\Http\Pages\Publication\Resolvers\Support\PublicationTabReader;
use App\Http\Pages\Sharing\Partials\Audit;
use App\Http\Pages\Sharing\Partials\Details;
use App\Http\Pages\Sharing\Resolvers\Support\ShareRead;
use App\Http\Pages\Sharing\ShowBuilder;
use App\Models\Sharing\Share;
use App\Models\Sharing\ShareMember;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Data\ShareMemberData;
use App\Sharing\Support\ShareAuditReader;
use App\Web\Contracts\PropertyResolver;
use App\Web\Creation\SurfaceContext;
use Illuminate\Support\Str;

/** @implements PropertyResolver<Component> */
final readonly class ShareBodyResolver implements PropertyResolver
{
    public function __construct(
        private ShareRead $shares,
        private ShareAuditReader $audits,
        private PublicationTabReader $tabs,
    ) {}

    public function resolve(SurfaceContext $context): Component
    {
        $share = $this->shares->forVisit($context);
        $cursor = $context->queryValue('auditAfter');

        $tabs = [
            new PublicationTab('share', 'Share', fn () => $this->details($share)),
            new PublicationTab('audit', 'Audit', fn () => Audit::from([
                'key' => 'audit',
                'props' => ShareAuditData::fromPage($this->audits->page(
                    $share,
                    is_string($cursor) && Str::isUlid($cursor) ? $cursor : null,
                )),
            ])),
        ];

        return $this->tabs->shownFor($tabs, $context->chosenTab(ShowBuilder::PAGE));
    }

    private function details(Share $share): Details
    {
        return Details::from([
            'key' => 'share',
            'state' => $share->status->value,
            'recordType' => $share->root_type,
            'gateway' => $share->gatewayKey(),
            'expires' => $share->expires_at->toIso8601String(),
            'members' => array_map(ShareMemberData::fromMember(...), ShareMember::findCurrentOf($share)),
        ]);
    }
}
