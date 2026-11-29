<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class AskPageData extends LayoutPageData
{
    /**
     * @use Buildable<AskPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = AskPageDataFields::class;
}
