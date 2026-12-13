<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a bookmark.
 */
interface BookmarkEvent extends BusMessage {}
