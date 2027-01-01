<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What the proxy of the demos asks, over the front door's port for it alone.
 */
#[Scoped]
abstract class DemoDoorRequest extends FormRequest {}
