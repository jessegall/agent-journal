<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Layouts;

use App\Http\Screens\Attributes\ParentPage;
use Domain\Instructions\Http\Pages\ShippedInstructionShowPage;

/**
 * A built-in instruction with one panel open beside it.
 */
#[ParentPage(ShippedInstructionShowPage::class)]
abstract class ShippedInstructionPanelPageLayout extends ShippedInstructionPageLayout {}
