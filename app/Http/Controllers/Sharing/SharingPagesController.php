<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Http\Requests\Sharing\ShareRequest;
use App\Http\View\Sharing\GatewaysPage;
use App\Http\View\Sharing\SharePage;
use App\Http\View\Sharing\SharePreviewPage;
use App\Http\View\Sharing\SharesPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Sharing pages, rendered from their page objects: the shares, the owner's preview of sharing a record, and the
 * share gateways.
 */
final readonly class SharingPagesController
{
    public const string SHARES_PAGE = 'sharing/Shares';

    public const string PREVIEW_PAGE = 'sharing/SharePreview';

    public const string GATEWAYS_PAGE = 'sharing/Gateways';

    public const string SHARE_PAGE = 'sharing/Share';

    public function __construct(private ResponseFactory $inertia) {}

    public function shares(): Response
    {
        return $this->inertia->render(self::SHARES_PAGE, SharesPage::from());
    }

    public function preview(): Response
    {
        return $this->inertia->render(self::PREVIEW_PAGE, SharePreviewPage::from());
    }

    public function gateways(): Response
    {
        return $this->inertia->render(self::GATEWAYS_PAGE, GatewaysPage::from());
    }

    public function share(ShareRequest $request): Response
    {
        return $this->inertia->render(self::SHARE_PAGE, SharePage::from(['share' => $request->share()]));
    }
}
