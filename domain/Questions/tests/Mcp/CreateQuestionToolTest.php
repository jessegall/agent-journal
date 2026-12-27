<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Domain\Questions\Models\Question;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateQuestionTool::class)]
final class CreateQuestionToolTest extends EngineTestCase
{
    private const string TITLE = 'Which database?';

    public function test_a_question_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateQuestionTool::class, [
            'title' => self::TITLE,
            'context' => 'Postgres or SQLite.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('questions', ['title' => self::TITLE]);
    }

    public function test_a_question_offers_its_choices(): void
    {
        $this->actor();

        JournalServer::tool(CreateQuestionTool::class, [
            'title' => self::TITLE,
            'context' => 'It has to run anywhere.',
            'choices' => [['label' => 'Postgres', 'note' => 'One more service.'], ['label' => 'SQLite']],
            'takesSeveral' => true,
        ])->assertHasNoErrors();

        $question = Question::query()->sole();

        $this->assertTrue($question->takes_several);
        $this->assertSame(['Postgres', 'SQLite'], $question->choices->toCollection()->pluck('label')->all());
        $this->assertSame('One more service.', $question->choices->toCollection()->first()->note->get());
    }
}
