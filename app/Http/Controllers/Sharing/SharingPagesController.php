<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Http\Requests\Sharing\ShareRequest;
use App\Http\Pages\Gateways\GatewaysPage;
use App\Http\Pages\Share\SharePage;
use App\Http\Pages\SharePreview\SharePreviewPage;
use App\Http\Pages\Shares\SharesPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Sharing pages, rendered from their page objects: the shares, the owner's preview of sharing a record, and the
 * share gateways.
 */
final readonly class SharingPagesController
{
    public const string SHARES_PAGE = 'sharing/Index';

    public const string PREVIEW_PAGE = 'sharing/SharePreview';

    public const string GATEWAYS_PAGE = 'sharing/Gateways';

    public const string SHARE_PAGE = 'sharing/Share';

    public function __construct(private ResponseFactory $inertia) {}

    public function shares(): Response
    {
        $page = SharesPage::from();

        return $this->inertia->render(self::SHARES_PAGE, $page)->with('title', $page->title());
    }

    public function preview(): Response
    {
        $page = SharePreviewPage::from();

        return $this->inertia->render(self::PREVIEW_PAGE, $page)->with('title', $page->title());
    }

    public function gateways(): Response
    {
        $page = GatewaysPage::from();

        return $this->inertia->render(self::GATEWAYS_PAGE, $page)->with('title', $page->title());
    }

    public function share(ShareRequest $request): Response
    {
        $page = SharePage::from();

        return $this->inertia->render(self::SHARE_PAGE, $page)->with('title', $page->title());
    }
}
