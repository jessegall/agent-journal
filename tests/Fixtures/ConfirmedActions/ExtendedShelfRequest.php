<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions;

use Illuminate\Container\Attributes\Scoped;

/**
 * Has no mark of its own, only that of the request it extends.
 */
#[Scoped]
final class ExtendedShelfRequest extends MarkedShelfRequest {}
