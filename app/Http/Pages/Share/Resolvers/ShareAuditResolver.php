<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\Requests\Sharing\ShareRequest;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Support\ShareAuditReader;
use Spatie\LaravelData\Optional;

/**
 * A page of the share's audit while the page is at its audit tab; none at another tab.
 *
 * @extends Resolver<ShareAuditData|Optional>
 */
final class ShareAuditResolver extends Resolver
{
    public function __construct(
        private readonly ShareResolver $share,
        private readonly ShareRequest $request,
        private readonly ShareAuditReader $audits,
    ) {}

    public function resolve(): ShareAuditData|Optional
    {
        if ($this->request->chosenTab('share') !== 'audit') {
            return Optional::create();
        }

        return ShareAuditData::from($this->audits->page($this->share->resolve(), $this->request->auditAfter()));
    }
}
