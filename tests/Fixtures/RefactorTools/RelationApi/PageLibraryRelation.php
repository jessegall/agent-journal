<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationApi;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The library a book comes from, as a relation class of its own.
 *
 * @extends BelongsTo<Library, Book>
 */
final class PageLibraryRelation extends BelongsTo {}
