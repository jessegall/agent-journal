<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request to open the share dialog of a record.
 */
#[Scoped]
final class OpenShareRequest extends RecordShareRequest {}
