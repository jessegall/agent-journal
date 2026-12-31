<?php

declare(strict_types=1);

namespace Domain\Questions\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Questions;
use Domain\Questions\QuestionFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The questions as other domains use them; a find gives only those whoever acts may read.
 *
 * @extends ResourceApi<QuestionContract, QuestionFilters>
 */
#[Scoped]
#[Bind(Questions\QuestionsApi::class)]
interface QuestionsApi extends ResourceApi
{
    /**
     * Withdraws an open question with the reason; only a user who may change it, or the agent that asked it, may.
     */
    public function withdraw(string $questionId, string $reason): void;
}
