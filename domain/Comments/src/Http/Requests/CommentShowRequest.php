<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class CommentShowRequest extends CommentRequest {}
