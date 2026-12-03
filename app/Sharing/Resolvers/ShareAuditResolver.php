<?php

declare(strict_types=1);

namespace App\Sharing\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Sharing\ShareRequest;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Support\ShareAuditReader;

/**
 * A page of the share's audit while the page is at its audit tab; none at another tab.
 *
 * @extends Resolver<ShareAuditData|null>
 */
final class ShareAuditResolver extends Resolver
{
    public function __construct(
        private readonly ShareResolver $share,
        private readonly ShareRequest $request,
        private readonly ShareAuditReader $audits,
    ) {}

    public function resolve(): ShareAuditData|null
    {
        if ($this->request->chosenTab('share') !== 'audit') {
            return null;
        }

        return ShareAuditData::fromPage($this->audits->page($this->share->resolve(), $this->request->auditAfter()));
    }
}
