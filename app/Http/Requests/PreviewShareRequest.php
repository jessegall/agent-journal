<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request to see the page a reader of a public link would get.
 */
#[Scoped]
final class PreviewShareRequest extends RecordShareRequest {}
