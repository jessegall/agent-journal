<?php

declare(strict_types=1);

namespace Tests\Fixtures\EndpointRequests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request that makes a shelf.
 */
#[Scoped]
final class ShelfStoreRequest extends ShelfRequest {}
