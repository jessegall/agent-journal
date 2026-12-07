<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\StateProvider;
use Domain\Questions\Policies\QuestionPolicy;
use Domain\Questions\Support\States\AwaitQuestionAnswerState;
use Domain\Questions\Support\States\QuestionRootState;

final class QuestionsDomain extends Domain implements BaseStateProvider, McpToolProvider, PolicyProvider, StateProvider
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

    public function policies(): array
    {
        return [new PolicyDefinition(QuestionPolicy::class, [AccessType::AnswerQuestion])];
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
