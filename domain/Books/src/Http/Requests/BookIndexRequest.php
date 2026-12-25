<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the list of books.
 */
#[Scoped]
final class BookIndexRequest extends BookRequest {}
