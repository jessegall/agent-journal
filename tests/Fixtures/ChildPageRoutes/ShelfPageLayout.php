<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPageRoutes;

use App\Http\Screens\Attributes\ParentPage;

/**
 * What every page of a shelf shares.
 */
#[ParentPage(ShelfShowPage::class)]
abstract class ShelfPageLayout {}
