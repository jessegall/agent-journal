<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the list of shelves.
 */
#[Scoped]
final class ShelvesIndexRequest extends TestLibraryRequest {}
