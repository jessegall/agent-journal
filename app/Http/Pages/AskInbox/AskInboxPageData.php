<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class AskInboxPageData extends LayoutPageData
{
    /**
     * @use Buildable<AskInboxPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = AskInboxPageDataFields::class;
}
