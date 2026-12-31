<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReservedPageProps\app\Http;

use Spatie\LaravelData\Attributes\Hidden;

final class LentShelfPage extends ShelfPage
{
    #[Hidden]
    public string $shell;

    public function __construct(public readonly string $system) {}
}
