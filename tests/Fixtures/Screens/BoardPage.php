<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Http\Screens\Attributes\ParentPage;

/**
 * A page that holds child screens.
 */
#[ParentPage(BoardShowPage::class)]
abstract class BoardPage {}
