<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Mcp\JournalServer;
use App\Mcp\Tools\ConfirmTool;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Domain\Questions\Models\Question;
use Domain\Questions\Tests\Support\SeedsShownQuestions;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateQuestionTool::class)]
final class CreateQuestionToolTest extends EngineTestCase
{
    use SeedsShownQuestions;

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
            'choices' => [
                [
                    'label' => 'Postgres',
                    'note' => 'One more service.',
                ],
                ['label' => 'SQLite'],
            ],
            'takesSeveral' => true,
        ])->assertHasNoErrors();

        $question = Question::query()->sole();

        $this->assertTrue($question->takes_several);
        $this->assertSame(['Postgres', 'SQLite'], $question->choices->toCollection()->pluck('label')->all());
        $this->assertSame('One more service.', $question->choices->toCollection()->first()->note->get());
    }

    public function test_a_question_shows_an_uploaded_picture_with_its_size(): void
    {
        $picture = $this->picture();

        JournalServer::tool(CreateQuestionTool::class, [
            'title' => self::TITLE,
            'context' => 'Look.',
            'shows' => [[
                'record' => "upload:{$picture->id}",
                'name' => 'Logo',
            ]],
        ])->assertHasNoErrors();

        $shown = Question::query()->sole()->shownAt(1, 0)->get();

        $this->assertSame([40, 20], [$shown->width->get(), $shown->height->get()]);
    }

    public function test_what_follows_a_denial_belongs_in_that_question_unless_it_is_about_something_else(): void
    {
        $picture = $this->picture();
        $asked = [
            'title' => self::TITLE,
            'context' => 'Look.',
            'shows' => [[
                'record' => "upload:{$picture->id}",
                'name' => 'Logo',
            ]],
        ];

        JournalServer::tool(CreateQuestionTool::class, $asked)->assertHasNoErrors();

        $first = Question::query()->sole();
        $denial = AnswerQuestionData::new('Too dark.', QuestionVerdict::Denied, 1);

        $this->dispatch(new AnswerQuestionCommand($first->id, $denial));

        $confirmationId = (string) Str::freezeUlids();

        JournalServer::tool(CreateQuestionTool::class, $asked)->assertHasNoErrors()->assertSee([
            $confirmationId,
            $first->id,
        ]);

        Str::createUlidsNormally();

        $this->assertDatabaseCount('questions', 1);

        JournalServer::tool(ConfirmTool::class, ['id' => $confirmationId, 'answer' => 'It is about the poster.'])
            ->assertHasNoErrors();

        $this->assertDatabaseCount('questions', 2);
    }

    public function test_a_path_and_a_record_that_is_not_there_are_refused(): void
    {
        $this->actor();

        foreach ([
            '/tmp/logo.png' => 'uploads_create',
            'upload:01missing' => 'upload:01missing',
        ] as $record => $named) {
            JournalServer::tool(CreateQuestionTool::class, [
                'title' => self::TITLE,
                'context' => 'Look.',
                'shows' => [[
                    'record' => $record,
                    'name' => 'Logo',
                ]],
            ])->assertHasErrors([$named]);
        }

        $this->assertDatabaseCount('questions', 0);
    }
}
