<?php

declare(strict_types=1);

namespace Domain\Questions\Contracts;

use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Questions\Models\Question;

/**
 * A question handler that acts on the one question its command names: the question it reads is limited to that one.
 */
#[Scoped(Question::class, new IdScope('questionId'))]
interface QuestionTargetHandler {}
