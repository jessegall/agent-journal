<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class QuestionShowRequest extends QuestionRequest {}
