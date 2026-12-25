<?php

declare(strict_types=1);

namespace Domain\Books\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class BookPageCommentsRequest extends BookPageRequest {}
