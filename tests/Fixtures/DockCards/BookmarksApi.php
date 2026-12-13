<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The API of the bookmarks fixture domain, which nothing outside it needs.
 */
final readonly class BookmarksApi implements DomainApi {}
