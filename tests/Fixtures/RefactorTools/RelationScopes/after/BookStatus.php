<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationScopes;

/**
 * Whether a book is on its shelf.
 */
enum BookStatus: string
{
    case Shelved = 'shelved';
    case Lent = 'lent';
}
