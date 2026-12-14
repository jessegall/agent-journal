<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PageRoutes\src;

use App\Http\Screens\Attributes\Route;
use Illuminate\Routing\Middleware\ThrottleRequests;
/**
 * The shelf with its books.
 */
#[Route('/shelves/{shelf}', 'shelves.show', ['guest', ThrottleRequests::class])]
final class ShelfIndexPage
{
    public string $title = '';
}
