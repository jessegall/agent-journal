<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptServices;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Filesystem\Filesystem;

#[Scoped]
final class SignedInReader {}

#[Singleton]
final class ShelfCatalogue
{
    public function __construct(private Filesystem $files, private SignedInReader $reader) {}
}

#[Singleton]
final class ReturnedBooks
{
    public function __construct(private Dispatcher $jobs) {}
}

#[Singleton]
final class OpeningHours
{
    public function __construct(private Filesystem $files, private ShelfCatalogue $shelves) {}
}

#[Scoped]
final class LoanDesk
{
    public function __construct(private Dispatcher $jobs, private SignedInReader $reader) {}
}
