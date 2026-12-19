<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceCalls\Support;

final readonly class NewShelf
{
    public function __construct(public string $title, public string|null $room = null) {}
}
