<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionalInterfaces;

use Countable;
use Iterator;

function countItems(object $items): int
{
    return $items instanceof Countable ? $items->count() : 0;
}

function readItem(object $items): mixed
{
    if ($items instanceof Iterator) {
        return $items->current();
    } else {
        return null;
    }
}

function readAfterGuard(object $items): mixed
{
    if (! $items instanceof Iterator) {
        return null;
    }

    return $items->key();
}

function countOther(object $items, Countable $other): int
{
    return $items instanceof Countable ? $other->count() : 0;
}

function readException(object $value): string
{
    return $value instanceof \RuntimeException ? $value->getMessage() : '';
}
