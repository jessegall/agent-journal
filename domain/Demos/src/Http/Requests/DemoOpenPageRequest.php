<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The page that opens a demo.
 */
#[Scoped]
final class DemoOpenPageRequest extends DemoLaunchRequest {}
