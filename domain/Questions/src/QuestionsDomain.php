<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\StateProvider;
use App\Support\Domain;
use App\Support\Eloquent\Concerns\HasStates;
use App\Support\Exports;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Contracts\QuestionSummaryReader;
use Domain\Questions\Data\QuestionNotificationKeys;
use Domain\Questions\Data\QuestionSummary;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionAsked;
use Domain\Questions\Support\ShownQuestion;
use Domain\Questions\Support\States\AwaitQuestionAnswerState;

final class QuestionsDomain extends Domain implements McpToolProvider, StateProvider
{
    use HasStates;

    public function description(): string
    {
        return 'Questions an actor asks another in an inbox, open or with options, and their answers.';
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [];
    }

    public function exports(): Exports
    {
        return Exports::make()
            ->commands(AnswerQuestionCommand::class)
            ->events(QuestionAsked::class, QuestionAnswered::class)
            ->contracts(QuestionSummaryReader::class)
            ->values(QuestionNotificationKeys::class, QuestionSummary::class, ShownQuestion::class)
            ->build();
    }

    public function mcpResources(): array
    {
        return [];
    }

    public function overviewContributions(): array
    {
        return [];
    }

    public function states(): array
    {
        return [
            AwaitQuestionAnswerState::class,
        ];
    }
}
