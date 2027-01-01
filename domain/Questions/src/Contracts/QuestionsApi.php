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
     * Asks, as whoever acts, to accept or deny what was made.
     *
     * @param  string  $title
     * @param  string  $context
     * @param  list<array{record: string, name: string}>  $shows  each an upload, document or artifact by type:id
     * @return QuestionContract
     */
    public function askAbout(string $title, string $context, array $shows): QuestionContract;

    /**
     * Gives a question a new version of what it shows, which opens a refused one again; only the agent that asked it,
     * or a user who may change it, may.
     *
     * @param  string  $questionId
     * @param  list<array{record: string, name: string}>  $shows
     */
    public function showAgain(string $questionId, array $shows): void;

    /**
     * Withdraws an open question with the reason; only a user who may change it, or the agent that asked it, may.
     */
    public function withdraw(string $questionId, string $reason): void;
}
