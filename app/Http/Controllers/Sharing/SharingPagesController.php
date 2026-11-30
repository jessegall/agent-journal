<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Http\View\Sharing\SharePreviewPage;
use App\Http\View\Sharing\SharesPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Sharing pages, rendered from their page objects: the shares, and the owner's preview of sharing a record.
 */
final readonly class SharingPagesController
{
    public const string SHARES_PAGE = 'sharing/Shares';

    public const string PREVIEW_PAGE = 'sharing/SharePreview';

    public function __construct(private ResponseFactory $inertia) {}

    public function shares(): Response
    {
        return $this->inertia->render(self::SHARES_PAGE, SharesPage::from());
    }

    public function preview(): Response
    {
        return $this->inertia->render(self::PREVIEW_PAGE, SharePreviewPage::from());
    }
}
