<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EndpointRequests;

use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Attributes\PageRequest;

#[Route('/shelves', 'shelves.index')]
#[PageRequest(ShelfIndexRequest::class)]
final class ShelfIndexPage extends PageObject {}
