<?php

declare(strict_types=1);

namespace Tests\Fixtures\EndpointRequests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page of one shelf.
 */
#[Scoped]
final class ShelfShowRequest extends ShelfRequest {}
