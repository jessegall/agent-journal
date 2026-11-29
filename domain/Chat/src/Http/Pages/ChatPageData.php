<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class ChatPageData extends LayoutPageData
{
    /**
     * @use Buildable<ChatPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = ChatPageDataFields::class;
}
