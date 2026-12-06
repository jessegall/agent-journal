<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\Support;

use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Questions\Models\Question;

// ----------[ Resolver Scopes ]----------

#[Scoped(Question::class, new IdScope('questionId'))]

abstract readonly class QuestionTargetHandler extends QuestionCommandHandler {}
