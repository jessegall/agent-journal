<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request at the address a tab is read from.
 */
#[Scoped]
final class ReadTabRequest extends TabRequest {}
