<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Enums;

/**
 * What a search request asks: fresh words, the next page of an earlier search, or a page of the sources.
 *
 * @deprecated
 */
enum SearchRequestType: string
{
    case Fresh = 'fresh';
    case Continuation = 'continuation';
    case Discovery = 'discovery';
}
