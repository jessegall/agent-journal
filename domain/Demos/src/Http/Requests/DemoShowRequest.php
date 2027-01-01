<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The page of one demo.
 */
#[Scoped]
final class DemoShowRequest extends DemoLaunchRequest {}
