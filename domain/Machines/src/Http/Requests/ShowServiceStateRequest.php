<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the service for the whole state.
 */
#[Scoped]
final class ShowServiceStateRequest extends ConnectionServiceRequest {}
