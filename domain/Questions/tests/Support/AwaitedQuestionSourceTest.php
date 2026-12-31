<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Support;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Support\AwaitedQuestionSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AwaitedQuestionSource::class)]
final class AwaitedQuestionSourceTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_waits_for_its_open_questions_and_not_for_an_answered_one(): void
    {
        $agent = $this->agentActor();
        $this->actor();

        [$open, $answered] = $this->asActor($agent, fn (): array => [
            $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new(title: 'Which database?', context: 'Two are possible.'))),
            $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new(title: 'Which queue?', context: 'Two are possible.'))),
        ]);

        $this->dispatch(new AnswerQuestionCommand($answered->id, AnswerQuestionData::new('Redis.')));

        $found = $this->app->make(AwaitedQuestionSource::class)->awaitedBy($agent, 5);

        $this->assertSame(1, $found->count);
        $this->assertStringContainsString($open->id, $found->answers[0]->line);
        $this->assertStringContainsString('Which database?', $found->answers[0]->line);
    }
}
