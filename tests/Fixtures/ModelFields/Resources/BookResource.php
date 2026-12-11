<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelFields\Resources;

use Spatie\LaravelData\Resource;

/**
 * A book as it is sent out: its title and its page count.
 */
final class BookResource extends Resource
{
    public function __construct(public readonly string $title, public readonly int $pageCount) {}
}
