<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class RunTextStoreRequest extends RunTextRequest {}
