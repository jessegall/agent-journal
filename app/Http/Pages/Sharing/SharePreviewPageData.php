<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class SharePreviewPageData extends LayoutPageData
{
    /**
     * @use Buildable<SharePreviewPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = SharePreviewPageDataFields::class;
}
