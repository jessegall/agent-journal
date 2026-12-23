<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EndpointRequests;

use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;

#[Route('/shelves', 'shelves.index')]
final class ShelfIndexPage extends PageObject {}
