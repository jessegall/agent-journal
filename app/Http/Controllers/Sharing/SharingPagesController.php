<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Http\Pages\Gateways\GatewaysPage;
use App\Http\Pages\Share\ShareAuditPage;
use App\Http\Pages\Share\ShareDetailsPage;
use App\Http\Pages\Shares\Preview\SharePreviewPage;
use App\Http\Pages\Shares\SharesPage;
use App\Http\Requests\Sharing\ShareRequest;

/**
 * The Sharing pages, rendered from their page objects: the shares, the owner's preview of sharing a record, and the
 * share gateways.
 */
final readonly class SharingPagesController
{
    public function shares(): SharesPage
    {
        return SharesPage::from();
    }

    public function preview(): SharePreviewPage
    {
        return SharePreviewPage::from();
    }

    public function gateways(): GatewaysPage
    {
        return GatewaysPage::from();
    }

    public function share(ShareRequest $request): ShareDetailsPage
    {
        return ShareDetailsPage::from();
    }

    public function shareAudit(ShareRequest $request): ShareAuditPage
    {
        return ShareAuditPage::from();
    }
}
