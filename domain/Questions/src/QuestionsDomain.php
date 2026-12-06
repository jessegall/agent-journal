<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\StateProvider;
use App\Support\NamespaceExports;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Contracts\QuestionSummaryReader;
use Domain\Questions\Dtos\QuestionNotificationKeys;
use Domain\Questions\Dtos\QuestionSummary;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionRequested;
use Domain\Questions\Support\ShownQuestion;
use Domain\Questions\Support\States\AwaitQuestionAnswerState;
use Domain\Questions\Support\States\QuestionRootState;

final class QuestionsDomain extends Domain implements BaseStateProvider, McpToolProvider, StateProvider
{
    use HasStates;

    public function description(): string
    {
        return 'Questions and answers';
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->commands(QuestionCommand::class)
            ->commands(AnswerQuestionCommand::class)
            ->events(QuestionRequested::class, QuestionAnswered::class)
            ->contracts(QuestionEntity::class, QuestionSummaryReader::class)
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

    public function baseStates(): array
    {
        return [QuestionRootState::class];
    }

    public function states(): array
    {
        return [
            QuestionRootState::class,
            AwaitQuestionAnswerState::class,
        ];
    }
}
