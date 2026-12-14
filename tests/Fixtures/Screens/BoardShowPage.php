<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Http\Screens\Attributes\Route;

/**
 * The board alone, at an address of its own.
 */
#[Route('/boards/{board}', 'boards.show', ['guest'])]
final class BoardShowPage extends BoardPage {}
