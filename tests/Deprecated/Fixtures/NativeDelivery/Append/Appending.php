<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Append;

use Spatie\LaravelData\Data;

final class Appending
{
    /** @return array<string, mixed> */
    public function show(Data $page, string $title): array
    {
        return [...$page->toArray(), 'title' => $title];
    }
}
