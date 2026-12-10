<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Gateways\GatewaysPage;
use App\Deprecated\Http\Pages\Share\ShareAuditPage;
use App\Deprecated\Http\Pages\Share\ShareDetailsPage;
use App\Deprecated\Http\Pages\Shares\Preview\SharePreviewPage;
use App\Deprecated\Http\Pages\Shares\SharesPage;
use App\Deprecated\Http\Requests\Sharing\ShareRequest;
use Inertia\Response;

/**
 * The Sharing pages, rendered from their page objects: the shares, the owner's preview of sharing a record, and the
 * share gateways.
 *
 * @deprecated
 */
final readonly class SharingPagesController extends JournalController
{
    public function shares(): Response
    {
        return $this->renderPage(SharesPage::class);
    }

    public function preview(): Response
    {
        return $this->renderPage(SharePreviewPage::class);
    }

    public function gateways(): Response
    {
        return $this->renderPage(GatewaysPage::class);
    }

    public function share(ShareRequest $request): Response
    {
        return $this->renderPage(ShareDetailsPage::class);
    }

    public function shareAudit(ShareRequest $request): Response
    {
        return $this->renderPage(ShareAuditPage::class);
    }
}
